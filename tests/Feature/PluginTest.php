<?php

declare(strict_types=1);

use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\FilamentBiopageServiceProvider;
use Linkxtr\FilamentBiopage\Resources\BioPageResource;
use Linkxtr\FilamentBiopage\Widgets\BioPageBlockPerformanceWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageCountryMatrixWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageOverviewStatsWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageViewsTrendChartWidget;

covers(FilamentBiopagePlugin::class, FilamentBiopageServiceProvider::class);

it('implements filament plugin contract with fluent toggles and defaults', function (): void {
    $plugin = FilamentBiopagePlugin::make();

    expect($plugin)->toBeInstanceOf(Plugin::class)
        ->and($plugin->getId())->toBe('filament-biopage')
        ->and($plugin->hasBioPages())->toBeTrue()
        ->and($plugin->hasAnalytics())->toBeTrue()
        ->and($plugin->isQrCodeEnabled())->toBeTrue()
        ->and($plugin->isCampaignsEnabled())->toBeTrue()
        ->and($plugin->isPixelsEnabled())->toBeTrue()
        ->and($plugin->getNavigationGroup())->toBeNull()
        ->and($plugin->getNavigationIcon())->toBeNull()
        ->and($plugin->getNavigationSort())->toBeNull()
        ->and($plugin->isTenantAware())->toBeTrue()
        ->and($plugin->getTenancyColumn())->toBeNull()
        ->and($plugin->getTenantKeyAttribute())->toBeNull();

    expect(FilamentBiopagePlugin::get())->toBeInstanceOf(FilamentBiopagePlugin::class)
        ->and(FilamentBiopagePlugin::find())->toBeInstanceOf(FilamentBiopagePlugin::class);

    $fluent = $plugin
        ->bioPages(false)
        ->analytics(false)
        ->qrCode(false)
        ->campaigns(false)
        ->pixels(false)
        ->navigationGroup('Marketing')
        ->navigationIcon('heroicon-o-sparkles')
        ->navigationSort(55)
        ->tenantAware(false)
        ->tenancyColumn('workspace_id')
        ->tenantKeyAttribute('uuid');

    expect($fluent)->toBe($plugin)
        ->and($plugin->hasBioPages())->toBeFalse()
        ->and($plugin->hasAnalytics())->toBeFalse()
        ->and($plugin->isQrCodeEnabled())->toBeFalse()
        ->and($plugin->isCampaignsEnabled())->toBeFalse()
        ->and($plugin->isPixelsEnabled())->toBeFalse()
        ->and($plugin->getNavigationGroup())->toBe('Marketing')
        ->and($plugin->getNavigationIcon())->toBe('heroicon-o-sparkles')
        ->and($plugin->getNavigationSort())->toBe(55)
        ->and($plugin->isTenantAware())->toBeFalse()
        ->and($plugin->getTenancyColumn())->toBe('workspace_id')
        ->and($plugin->getTenantKeyAttribute())->toBe('uuid');

    $plugin
        ->bioPages()
        ->analytics()
        ->qrCode()
        ->campaigns()
        ->pixels()
        ->navigationGroup()
        ->navigationIcon()
        ->navigationSort()
        ->tenantAware()
        ->tenancyColumn()
        ->tenantKeyAttribute();

    expect($plugin->hasBioPages())->toBeTrue()
        ->and($plugin->hasAnalytics())->toBeTrue()
        ->and($plugin->isQrCodeEnabled())->toBeTrue()
        ->and($plugin->isCampaignsEnabled())->toBeTrue()
        ->and($plugin->isPixelsEnabled())->toBeTrue()
        ->and($plugin->getNavigationGroup())->toBeNull()
        ->and($plugin->getNavigationIcon())->toBeNull()
        ->and($plugin->getNavigationSort())->toBeNull()
        ->and($plugin->isTenantAware())->toBeTrue()
        ->and($plugin->getTenancyColumn())->toBeNull()
        ->and($plugin->getTenantKeyAttribute())->toBeNull();
});

it('registers enabled resources and analytics widgets on panel', function (): void {
    $plugin = FilamentBiopagePlugin::make();
    $panel = Panel::make()
        ->id('full-panel')
        ->path('full-panel')
        ->plugin($plugin);

    $plugin->boot($panel);

    expect($panel->getResources())->toBe([
        BioPageResource::class,
    ])->and($panel->getWidgets())->toBe([
        BioPageOverviewStatsWidget::class,
        BioPageViewsTrendChartWidget::class,
        BioPageBlockPerformanceWidget::class,
        BioPageCountryMatrixWidget::class,
    ]);

    $minimalPanel = Panel::make()
        ->id('minimal-panel')
        ->path('minimal-panel')
        ->plugin(
            FilamentBiopagePlugin::make()
                ->bioPages(false)
                ->analytics(false),
        );

    expect($minimalPanel->getResources())->toBe([])
        ->and($minimalPanel->getWidgets())->toBe([]);
});

it('evaluates qrCode, campaigns, and pixels closures lazily after register and boot', function (): void {
    $calls = 0;
    $qrEnabled = false;
    $campaignsEnabled = false;
    $pixelsEnabled = false;

    $plugin = FilamentBiopagePlugin::make()
        ->qrCode(static function () use (&$calls, &$qrEnabled): bool {
            ++$calls;

            return $qrEnabled;
        })
        ->campaigns(static function () use (&$calls, &$campaignsEnabled): bool {
            ++$calls;

            return $campaignsEnabled;
        })
        ->pixels(static function () use (&$calls, &$pixelsEnabled): bool {
            ++$calls;

            return $pixelsEnabled;
        });

    $panel = Panel::make()
        ->id('lazy-biopage-panel')
        ->path('lazy-biopage-panel')
        ->plugin($plugin);

    $plugin->boot($panel);

    expect($calls)->toBe(0)
        ->and($plugin->isQrCodeEnabled())->toBeFalse()
        ->and($plugin->isCampaignsEnabled())->toBeFalse()
        ->and($plugin->isPixelsEnabled())->toBeFalse()
        ->and($calls)->toBe(3);

    $qrEnabled = true;
    $campaignsEnabled = true;
    $pixelsEnabled = true;

    expect($plugin->isQrCodeEnabled())->toBeTrue()
        ->and($plugin->isCampaignsEnabled())->toBeTrue()
        ->and($plugin->isPixelsEnabled())->toBeTrue()
        ->and($calls)->toBe(6);
});

it('returns null from find() when plugin is not registered or panel is null', function (): void {
    $panel = Panel::make()->id('bare')->path('bare');
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(FilamentBiopagePlugin::find())->toBeNull();

    $original = Filament::getFacadeRoot();
    $manager = Mockery::mock(FilamentManager::class);
    $manager->shouldReceive('getCurrentOrDefaultPanel')->once()->andReturnNull();
    Filament::swap($manager);

    try {
        expect(FilamentBiopagePlugin::find())->toBeNull();
    } finally {
        Filament::swap($original);
    }
});

it('merges default package configuration, loads views and translations, and registers publishable tags', function (): void {
    expect(config('filament-biopage.navigation.group'))->toBe('Bio Pages')
        ->and(config('filament-biopage.navigation.icon'))->toBe('heroicon-o-identification')
        ->and(config('filament-biopage.navigation.sort'))->toBe(20)
        ->and(config('filament-biopage.qr.preview_size'))->toBe(240)
        ->and(config('filament-biopage.qr.download_size'))->toBe(1024)
        ->and(config('filament-biopage.qr.margin'))->toBe(2)
        ->and(config('filament-biopage.analytics.trend_days'))->toBe(30)
        ->and(config('filament-biopage.analytics.top_blocks_limit'))->toBe(10)
        ->and(config('filament-biopage.analytics.country_matrix_limit'))->toBe(20);

    $hints = app('view')->getFinder()->getHints();
    expect($hints)->toHaveKey('filament-biopage')
        ->and(realpath($hints['filament-biopage'][0]))->toBe(realpath(__DIR__.'/../../resources/views'));

    expect(__('filament-biopage::biopage.navigation.label'))->toBe('Bio Pages');

    $expectedConfig = realpath(__DIR__.'/../../config/filament-biopage.php');
    $expectedViews = realpath(__DIR__.'/../../resources/views');
    $expectedLang = realpath(__DIR__.'/../../resources/lang');

    $configPublishes = ServiceProvider::pathsToPublish(FilamentBiopageServiceProvider::class, 'filament-biopage-config');
    $configKey = (string) array_key_first($configPublishes);
    expect(realpath($configKey))->toBe($expectedConfig)
        ->and($configPublishes[$configKey])->toBe(config_path('filament-biopage.php'));

    $viewsPublishes = ServiceProvider::pathsToPublish(FilamentBiopageServiceProvider::class, 'filament-biopage-views');
    $viewsKey = (string) array_key_first($viewsPublishes);
    expect(realpath($viewsKey))->toBe($expectedViews)
        ->and($viewsPublishes[$viewsKey])->toBe(resource_path('views/vendor/filament-biopage'));

    $langPublishes = ServiceProvider::pathsToPublish(FilamentBiopageServiceProvider::class, 'filament-biopage-translations');
    $langKey = (string) array_key_first($langPublishes);
    expect(realpath($langKey))->toBe($expectedLang)
        ->and($langPublishes[$langKey])->toBe(lang_path('vendor/filament-biopage'));

    $combined = ServiceProvider::pathsToPublish(FilamentBiopageServiceProvider::class, 'filament-biopage');
    $realCombined = [];
    foreach ($combined as $src => $dest) {
        $realCombined[realpath((string) $src)] = $dest;
    }

    expect($realCombined)->toBe([
        $expectedConfig => config_path('filament-biopage.php'),
        $expectedViews => resource_path('views/vendor/filament-biopage'),
        $expectedLang => lang_path('vendor/filament-biopage'),
    ]);
});
