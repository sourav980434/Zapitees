<?php

use App\Services\Modules\DriverFactory;
use App\Services\Modules\ModuleManager;

if (! function_exists('zp_modules')) {
    function zp_modules(): ModuleManager
    {
        return app(ModuleManager::class);
    }
}

if (! function_exists('zp_module')) {
    function zp_module(string $key): bool
    {
        return zp_modules()->isEnabled($key);
    }
}

if (! function_exists('zp_module_config')) {
    function zp_module_config(string $key, string $field, mixed $default = null): mixed
    {
        return zp_modules()->get($key, $field, $default);
    }
}

if (! function_exists('zp_drivers')) {
    function zp_drivers(): DriverFactory
    {
        return app(DriverFactory::class);
    }
}

if (! function_exists('zp_setting')) {
    function zp_setting(string $key, mixed $default = null): mixed
    {
        return zp_modules()->getSetting($key, $default);
    }
}

if (! function_exists('zp_media_url')) {
    function zp_media_url(string $relativePath): string
    {
        $clean = ltrim($relativePath, '/');
        $cdnBase = zp_module('cloudflare_cdn')
            ? rtrim((string) zp_module_config('cloudflare_cdn', 'cdn_url', ''), '/')
            : '';

        return $cdnBase !== '' ? "{$cdnBase}/{$clean}" : asset($clean);
    }
}
