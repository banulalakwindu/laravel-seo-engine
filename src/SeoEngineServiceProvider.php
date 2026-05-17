<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine;

use Banulakwin\SeoEngine\Console\SyncPageSeo;
use Banulakwin\SeoEngine\Services\SeoService;
use Banulakwin\SeoEngine\Support\InertiaSeoImageResolver;
use Banulakwin\SeoEngine\Support\JsonLdTemplateResolver;
use Illuminate\Support\ServiceProvider;

final class SeoEngineServiceProvider extends ServiceProvider
{
    private function registerPublishing(): void
    {
        $this->publishes([
            __DIR__ . '/../config/seo.php' => config_path('seo.php'),
        ], 'seo-engine-config');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'seo-engine-migrations');
    }

    private function registerMigrations(): void
    {
        if (! (bool) config('seo.register_migrations', true)) {
            return;
        }

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/seo.php', 'seo');

        $this->app->singleton(SeoService::class);
        $this->app->singleton(InertiaSeoImageResolver::class);
        $this->app->singleton(JsonLdTemplateResolver::class);
    }

    public function boot(): void
    {
        $this->registerPublishing();
        $this->registerMigrations();

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncPageSeo::class,
            ]);
        }
    }
}
