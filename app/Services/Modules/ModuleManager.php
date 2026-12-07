<?php

namespace App\Services\Modules;

use App\Models\IntegrationLog;
use App\Models\ModuleConfig;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Central control plane for all configurable integrations, business features, and storefront sections.
 */
class ModuleManager
{
    private const CACHE_KEY = 'zapitees.module_configs.v1';

    private const SETTINGS_CACHE_KEY = 'zapitees.store_settings.v1';

    private ?array $inMemoryRecords = null;

    private ?bool $tableReady = null;

    /**
     * Determine whether a module is active, giving priority to .env kill-switch override, then DB, then config defaults.
     */
    public function isEnabled(string $key): bool
    {
        $definition = $this->definition($key);
        if ($definition === null) {
            return false;
        }

        $envOverride = $this->readEnvOverride($key);
        if ($envOverride !== null) {
            return $envOverride;
        }

        $record = $this->records()[$key] ?? null;

        return $record !== null
            ? (bool) $record['is_enabled']
            : (bool) ($definition['default_enabled'] ?? false);
    }

    public function hasEnvOverride(string $key): bool
    {
        return $this->readEnvOverride($key) !== null;
    }

    public function mode(string $key): string
    {
        $definition = $this->definition($key);
        $record = $this->records()[$key] ?? null;

        return $record['mode'] ?? ($definition['default_mode'] ?? 'sandbox');
    }

    /**
     * Retrieve a decrypted module field value, falling back to schema default.
     */
    public function get(string $key, string $field, mixed $default = null): mixed
    {
        $definition = $this->definition($key);
        $fieldSchema = $definition['fields'][$field] ?? null;
        $record = $this->records()[$key] ?? null;
        $raw = $record['settings'][$field] ?? null;

        if ($raw === null || $raw === '') {
            return $fieldSchema['default'] ?? $default;
        }

        if (($fieldSchema['secret'] ?? false) === true && is_string($raw)) {
            try {
                return Crypt::decryptString($raw);
            } catch (DecryptException) {
                return $default;
            }
        }

        return $raw;
    }

    public function hasSecret(string $key, string $field): bool
    {
        $record = $this->records()[$key] ?? null;
        $raw = $record['settings'][$field] ?? null;

        return is_string($raw) && $raw !== '';
    }

    /**
     * Persist ON/OFF toggle, runtime mode, and encrypted/plain settings for a module.
     *
     * @param  array<string, mixed>  $input
     */
    public function set(string $key, bool $enabled, string $mode = 'sandbox', array $input = []): ModuleConfig
    {
        $definition = $this->definition($key) ?? throw new \InvalidArgumentException("Unknown module key [{$key}].");

        $existing = ModuleConfig::query()->where('key', $key)->first();
        $storedSettings = $existing?->settings ?? [];
        $schemaFields = $definition['fields'] ?? [];

        foreach ($schemaFields as $fieldKey => $meta) {
            if (! array_key_exists($fieldKey, $input)) {
                continue;
            }

            $incoming = $input[$fieldKey];
            $isSecret = ($meta['secret'] ?? false) === true;

            if ($isSecret) {
                // Keep existing encrypted secret if admin leaves secret input blank.
                if (is_string($incoming) && trim($incoming) !== '') {
                    $storedSettings[$fieldKey] = Crypt::encryptString(trim($incoming));
                }
            } elseif (($meta['type'] ?? '') === 'toggle') {
                $storedSettings[$fieldKey] = filter_var($incoming, FILTER_VALIDATE_BOOLEAN);
            } elseif (($meta['type'] ?? '') === 'number') {
                $storedSettings[$fieldKey] = is_numeric($incoming) ? +$incoming : ($meta['default'] ?? 0);
            } else {
                $storedSettings[$fieldKey] = is_string($incoming) ? trim($incoming) : $incoming;
            }
        }

        $record = ModuleConfig::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $definition['group'],
                'is_enabled' => $enabled,
                'mode' => ($definition['has_mode'] ?? false) ? $mode : 'live',
                'settings' => $storedSettings,
            ]
        );

        $this->logEvent($key, 'config_updated', 'ok', [
            'is_enabled' => $enabled,
            'mode' => $record->mode,
        ]);

        $this->flushCache();

        return $record;
    }

    public function toggle(string $key, bool $enabled): ModuleConfig
    {
        return $this->set($key, $enabled, $this->mode($key));
    }

    /**
     * Validate readiness of a module's required configuration without storing plaintext secrets in logs.
     *
     * @return array{ok: bool, message: string}
     */
    public function testReadiness(string $key): array
    {
        $enabled = $this->isEnabled($key);
        $missing = match ($key) {
            'razorpay' => $this->missingFields($key, ['key_id', 'key_secret']),
            'shiprocket' => $this->missingFields($key, ['email', 'password', 'pickup_postcode']),
            'sms_otp' => $this->missingFields($key, ['api_key', 'sender_id']),
            'email_smtp' => $this->missingFields($key, ['host', 'port', 'username', 'password']),
            'whatsapp_api' => $this->get($key, 'driver') === 'cloud_api'
                ? $this->missingFields($key, ['phone_number_id', 'access_token'])
                : $this->missingFields($key, ['phone_number']),
            'cloudflare_cdn' => $this->missingFields($key, ['cdn_url']),
            'analytics_ga4' => $this->missingFields($key, ['measurement_id']),
            'meta_pixel' => $this->missingFields($key, ['pixel_id']),
            'error_sentry' => $this->missingFields($key, ['dsn']),
            'gst_invoice' => $this->missingFields($key, ['legal_name', 'origin_state_code', 'default_hsn']),
            default => [],
        };

        $ok = count($missing) === 0;
        $status = $ok ? 'ready' : 'incomplete';
        $message = $ok
            ? ($enabled ? 'Module is ON and required settings are configured.' : 'Settings look complete (module is currently OFF).')
            : 'Missing required fields: '.implode(', ', $missing);

        if ($this->isTableReady()) {
            ModuleConfig::query()->where('key', $key)->update([
                'last_tested_at' => now(),
                'last_test_status' => $status,
                'last_test_message' => $message,
            ]);
            $this->logEvent($key, 'readiness_check', $status, ['missing' => $missing], $ok ? null : $message);
            $this->flushCache();
        }

        return ['ok' => $ok, 'message' => $message];
    }

    /**
     * Sync missing defaults from config/zapitees_modules.php without overwriting existing DB customizations.
     */
    public function syncDefaults(): void
    {
        if (! $this->isTableReady()) {
            return;
        }

        foreach (config('zapitees_modules.modules', []) as $key => $meta) {
            if (ModuleConfig::query()->where('key', $key)->exists()) {
                continue;
            }

            $defaults = [];
            foreach ($meta['fields'] ?? [] as $fieldKey => $fieldMeta) {
                if (array_key_exists('default', $fieldMeta)) {
                    $defaults[$fieldKey] = $fieldMeta['default'];
                }
            }

            ModuleConfig::query()->create([
                'key' => $key,
                'group' => $meta['group'],
                'is_enabled' => (bool) ($meta['default_enabled'] ?? false),
                'mode' => $meta['default_mode'] ?? 'sandbox',
                'settings' => $defaults,
            ]);
        }

        $this->flushCache();
    }

    /**
     * Build full view model for Admin Switchboard grouped tabs.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function groupedOverview(): array
    {
        $records = $this->records();
        $groups = [];

        foreach (config('zapitees_modules.groups', []) as $groupKey => $groupLabel) {
            $groups[$groupKey] = [
                'label' => $groupLabel,
                'items' => [],
            ];
        }

        foreach (config('zapitees_modules.modules', []) as $key => $meta) {
            $record = $records[$key] ?? null;
            $groups[$meta['group']]['items'][] = [
                'key' => $key,
                'name' => $meta['name'],
                'description' => $meta['description'],
                'fallback_note' => $meta['fallback_note'] ?? null,
                'has_mode' => (bool) ($meta['has_mode'] ?? false),
                'mode' => $this->mode($key),
                'is_enabled' => $this->isEnabled($key),
                'env_locked' => $this->hasEnvOverride($key),
                'fields' => $meta['fields'] ?? [],
                'last_test_status' => $record['last_test_status'] ?? null,
                'last_test_message' => $record['last_test_message'] ?? null,
                'last_tested_at' => $record['last_tested_at'] ?? null,
            ];
        }

        return $groups;
    }

    /**
     * Safe public configuration exposed to Storefront Blade & Alpine.js (never includes secrets).
     *
     * @return array<string, mixed>
     */
    public function publicFlags(): array
    {
        $flags = [];
        foreach (array_keys(config('zapitees_modules.modules', [])) as $key) {
            $flags[$key] = $this->isEnabled($key);
        }

        return [
            'modules' => $flags,
            'ga4_id' => $flags['analytics_ga4'] ? $this->get('analytics_ga4', 'measurement_id') : null,
            'gsc_meta' => $flags['analytics_ga4'] ? $this->get('analytics_ga4', 'search_console_meta') : null,
            'meta_pixel_id' => $flags['meta_pixel'] ? $this->get('meta_pixel', 'pixel_id') : null,
            'cdn_url' => $flags['cloudflare_cdn'] ? rtrim((string) $this->get('cloudflare_cdn', 'cdn_url', ''), '/') : null,
            'cod' => [
                'enabled' => $flags['cod'] ?? false,
                'fee_inr' => (int) $this->get('cod', 'fee_inr', 80),
                'max_order_inr' => (int) $this->get('cod', 'max_order_inr', 3000),
            ],
            'whatsapp' => [
                'enabled' => $flags['whatsapp_api'] ?? false,
                'driver' => $this->get('whatsapp_api', 'driver', 'click_to_chat'),
                'phone' => $this->get('whatsapp_api', 'phone_number', '919804349061'),
            ],
        ];
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        if (! $this->isTableReady()) {
            return $default;
        }

        $all = Cache::rememberForever(self::SETTINGS_CACHE_KEY, function (): array {
            return Setting::query()->pluck('value', 'key')->all();
        });

        return Arr::get($all, $key, $default);
    }

    public function setSetting(string $key, mixed $value, string $group = 'general'): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => is_array($value) ? json_encode($value) : (string) $value]
        );
        Cache::forget(self::SETTINGS_CACHE_KEY);
    }

    public function logEvent(
        string $moduleKey,
        string $event,
        string $status,
        array $summary = [],
        ?string $errorMessage = null
    ): void {
        if (! $this->isTableReady()) {
            return;
        }

        try {
            IntegrationLog::query()->create([
                'module_key' => $moduleKey,
                'event' => $event,
                'status' => $status,
                'payload_summary' => $summary,
                'error_message' => $errorMessage,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Never let integration logging interrupt storefront or checkout flow.
        }
    }

    public function flushCache(): void
    {
        $this->inMemoryRecords = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function definition(string $key): ?array
    {
        return config("zapitees_modules.modules.{$key}");
    }

    /**
     * @return list<string>
     */
    private function missingFields(string $key, array $required): array
    {
        $missing = [];
        foreach ($required as $field) {
            $meta = config("zapitees_modules.modules.{$key}.fields.{$field}", []);
            $hasVal = ($meta['secret'] ?? false)
                ? $this->hasSecret($key, $field)
                : filled($this->get($key, $field));
            if (! $hasVal) {
                $missing[] = $meta['label'] ?? $field;
            }
        }

        return $missing;
    }

    private function readEnvOverride(string $key): ?bool
    {
        $envKey = config('zapitees_modules.env_override_prefix', 'ZP_MODULE_').strtoupper($key);
        $raw = $_ENV[$envKey] ?? $_SERVER[$envKey] ?? getenv($envKey);

        if ($raw === false || $raw === null || $raw === '') {
            return null;
        }

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function records(): array
    {
        if ($this->inMemoryRecords !== null) {
            return $this->inMemoryRecords;
        }

        if (! $this->isTableReady()) {
            return $this->inMemoryRecords = [];
        }

        return $this->inMemoryRecords = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return ModuleConfig::query()
                ->get()
                ->keyBy('key')
                ->map(fn (ModuleConfig $m): array => [
                    'is_enabled' => $m->is_enabled,
                    'mode' => $m->mode,
                    'settings' => $m->settings ?? [],
                    'last_test_status' => $m->last_test_status,
                    'last_test_message' => $m->last_test_message,
                    'last_tested_at' => $m->last_tested_at?->diffForHumans(),
                ])
                ->all();
        });
    }

    private function isTableReady(): bool
    {
        if ($this->tableReady !== null) {
            return $this->tableReady;
        }

        try {
            return $this->tableReady = Schema::hasTable('module_configs');
        } catch (Throwable) {
            return $this->tableReady = false;
        }
    }
}
