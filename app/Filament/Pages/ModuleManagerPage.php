<?php

namespace App\Filament\Pages;

use App\Services\Modules\ModuleManager;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Interactive Admin Switchboard to toggle integrations/features ON/OFF and configure API keys safely.
 */
class ModuleManagerPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'System & Modules';

    protected static ?string $navigationLabel = 'Modules & Integrations';

    protected static ?string $slug = 'module-manager';

    protected static ?string $title = 'Modules & Integrations Switchboard';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.module-manager';

    public string $activeTab = 'external';

    public ?string $editingKey = null;

    public bool $editingEnabled = false;

    public string $editingMode = 'sandbox';

    /** @var array<string, mixed> */
    public array $formData = [];

    /** @var array<string, bool> */
    public array $secretFlags = [];

    public function getGroupsProperty(): array
    {
        return app(ModuleManager::class)->groupedOverview();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->editingKey = null;
    }

    public function toggleModule(string $key): void
    {
        $manager = app(ModuleManager::class);
        if ($manager->hasEnvOverride($key)) {
            Notification::make()
                ->title('Controlled by .env override')
                ->body("Remove ZP_MODULE_".strtoupper($key)." from .env to manage this switch in Admin.")
                ->warning()
                ->send();

            return;
        }

        $next = ! $manager->isEnabled($key);
        $manager->toggle($key, $next);

        Notification::make()
            ->title(($next ? 'Enabled: ' : 'Disabled: ').config("zapitees_modules.modules.{$key}.name"))
            ->success()
            ->send();
    }

    public function openConfigure(string $key): void
    {
        $manager = app(ModuleManager::class);
        $definition = config("zapitees_modules.modules.{$key}");
        if (! $definition) {
            return;
        }

        $this->editingKey = $key;
        $this->editingEnabled = $manager->isEnabled($key);
        $this->editingMode = $manager->mode($key);
        $this->formData = [];
        $this->secretFlags = [];

        foreach ($definition['fields'] ?? [] as $fieldKey => $meta) {
            $isSecret = ($meta['secret'] ?? false) === true;
            $this->secretFlags[$fieldKey] = $isSecret && $manager->hasSecret($key, $fieldKey);
            $this->formData[$fieldKey] = $isSecret
                ? ''
                : $manager->get($key, $fieldKey, $meta['default'] ?? '');
        }
    }

    public function closeConfigure(): void
    {
        $this->editingKey = null;
        $this->formData = [];
        $this->secretFlags = [];
    }

    public function saveConfiguration(): void
    {
        if (! $this->editingKey) {
            return;
        }

        $manager = app(ModuleManager::class);
        $manager->set($this->editingKey, $this->editingEnabled, $this->editingMode, $this->formData);
        $result = $manager->testReadiness($this->editingKey);

        Notification::make()
            ->title('Module configuration saved')
            ->body($result['message'])
            ->color($result['ok'] ? 'success' : 'warning')
            ->send();

        $this->closeConfigure();
    }

    public function testModule(string $key): void
    {
        $result = app(ModuleManager::class)->testReadiness($key);

        Notification::make()
            ->title($result['ok'] ? 'Ready' : 'Configuration Incomplete')
            ->body($result['message'])
            ->color($result['ok'] ? 'success' : 'warning')
            ->send();
    }
}
