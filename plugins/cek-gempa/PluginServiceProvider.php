<?php

namespace Plugins\CekGempa;

use Illuminate\Support\ServiceProvider;

class PluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->loadViewsFrom(__DIR__ . '/resources/views', 'cek-gempa');

        $this->loadTranslationsFrom(__DIR__ . '/lang', 'cek-gempa');

        $this->publishes([
            __DIR__ . '/assets' => public_path('plugins/cek-gempa'),
        ], 'cek-gempa-assets');

        $this->loadRoutesFrom(__DIR__ . '/routes.php');
    }
}
