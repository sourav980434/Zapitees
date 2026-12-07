<?php

namespace App\Providers;

use App\Services\Modules\DriverFactory;
use App\Services\Modules\ModuleManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleManager::class);
        $this->app->singleton(DriverFactory::class);
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Blade::if('module', function (string $key): bool {
            return app(ModuleManager::class)->isEnabled($key);
        });
    }
}
