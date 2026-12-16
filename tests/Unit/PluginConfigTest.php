<?php

declare(strict_types=1);

use Linkxtr\FilamentBiopage\Config\PluginConfig;

covers(PluginConfig::class);

it('resolves positive integers from config with strict validation and fallback', function (): void {
    config()->set('filament-biopage.test_int', 25);
    expect(PluginConfig::positiveInt('filament-biopage.test_int', 10))->toBe(25);

    config()->set('filament-biopage.test_int', '1');
    expect(PluginConfig::positiveInt('filament-biopage.test_int', 10))->toBe(1);

    config()->set('filament-biopage.test_int', 0);
    expect(PluginConfig::positiveInt('filament-biopage.test_int', 10))->toBe(10);

    config()->set('filament-biopage.test_int', -5);
    expect(PluginConfig::positiveInt('filament-biopage.test_int', 10))->toBe(10);

    config()->set('filament-biopage.test_int', '0.5');
    expect(PluginConfig::positiveInt('filament-biopage.test_int', 10))->toBe(10);

    config()->set('filament-biopage.test_int', 'not-a-number');
    expect(PluginConfig::positiveInt('filament-biopage.test_int', 10))->toBe(10);

    config()->set('filament-biopage.test_int', null);
    expect(PluginConfig::positiveInt('filament-biopage.test_int', 10))->toBe(10);
});
