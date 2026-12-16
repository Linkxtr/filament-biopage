<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage;

use Illuminate\Support\ServiceProvider;

final class FilamentBiopageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-biopage.php', 'filament-biopage');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-biopage');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-biopage');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/filament-biopage.php' => config_path('filament-biopage.php'),
            ], 'filament-biopage-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/filament-biopage'),
            ], 'filament-biopage-views');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/filament-biopage'),
            ], 'filament-biopage-translations');

            $this->publishes([
                __DIR__.'/../config/filament-biopage.php' => config_path('filament-biopage.php'),
                __DIR__.'/../resources/views' => resource_path('views/vendor/filament-biopage'),
                __DIR__.'/../resources/lang' => lang_path('vendor/filament-biopage'),
            ], 'filament-biopage');
        }
    }
}
