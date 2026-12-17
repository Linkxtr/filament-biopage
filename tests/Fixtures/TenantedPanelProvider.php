<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\FakeTenant;

final class TenantedPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('tenanted')
            ->path('tenanted')
            ->login()
            ->tenant(FakeTenant::class, slugAttribute: 'slug')
            ->plugin(FilamentBiopagePlugin::make());
    }
}
