<?php

namespace Tzsmm\NextBlade;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Tzsmm\NextBlade\Commands\BuildCommand;
use Tzsmm\NextBlade\Commands\InitCommand;

class NextBladeServiceProvider extends ServiceProvider
{
    /**
     * Register package services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/next-blade.php', 'next-blade');

        $this->app->singleton(HtmlToBladeCompiler::class, function ($app) {
            return new HtmlToBladeCompiler(config('next-blade'));
        });

        $this->app->singleton(BuildSyncer::class, function ($app) {
            return new BuildSyncer(
                config('next-blade'),
                $app->make(HtmlToBladeCompiler::class)
            );
        });
    }

    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        // Register .html as Blade-compiled views
        if (config('next-blade.register_html_extension', true)) {
            View::addExtension('html', 'blade');
        }

        // Publish configuration
        $this->publishes([
            __DIR__ . '/config/next-blade.php' => config_path('next-blade.php'),
        ], 'next-blade-config');

        // Publish frontend scaffold stubs
        $this->publishes([
            __DIR__ . '/../stubs/frontend/' => base_path('frontend/'),
        ], 'next-blade-frontend');

        // Register artisan commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                BuildCommand::class,
                InitCommand::class,
            ]);
        }
    }
}
