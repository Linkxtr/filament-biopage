<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Resources\BioPageResource;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\ListBioPages;
use Linkxtr\FilamentBiopage\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\Tenant;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\User;

covers(BioPageResource::class, ScopesToPluginTenant::class);

it('exposes expected navigation metadata, plugin overrides, and config fallbacks', function (): void {
    expect(BioPageResource::getNavigationIcon())->toBe('heroicon-o-identification')
        ->and(BioPageResource::getNavigationLabel())->toBe('Bio Pages')
        ->and(BioPageResource::getNavigationGroup())->toBe('Bio Pages')
        ->and(BioPageResource::getNavigationSort())->toBe(20)
        ->and(BioPageResource::getModelLabel())->toBe('Bio Page')
        ->and(BioPageResource::getPluralModelLabel())->toBe('Bio Pages')
        ->and(BioPageResource::getPages())->toHaveKeys(['index', 'create', 'edit'])
        ->and(BioPageResource::form(Schema::make())->getComponents())->not->toBeEmpty()
        ->and(BioPageResource::table(Table::make(new ListBioPages))->getColumns())->not->toBeEmpty();

    $panel = Panel::make()
        ->id('custom-nav')
        ->path('custom-nav')
        ->plugin(
            FilamentBiopagePlugin::make()
                ->navigationGroup('Growth')
                ->navigationIcon('heroicon-o-sparkles')
                ->navigationSort(99),
        );
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(BioPageResource::getNavigationGroup())->toBe('Growth')
        ->and(BioPageResource::getNavigationIcon())->toBe('heroicon-o-sparkles')
        ->and(BioPageResource::getNavigationSort())->toBe(99);

    $barePanel = Panel::make()->id('bare-nav')->path('bare-nav');
    Filament::registerPanel($barePanel);
    Filament::setCurrentPanel($barePanel);

    config()->set('filament-biopage.navigation.group', 'Custom Group');
    config()->set('filament-biopage.navigation.icon', 'heroicon-o-star');
    config()->set('filament-biopage.navigation.sort', 42);
    expect(BioPageResource::getNavigationGroup())->toBe('Custom Group')
        ->and(BioPageResource::getNavigationIcon())->toBe('heroicon-o-star')
        ->and(BioPageResource::getNavigationSort())->toBe(42);

    config()->set('filament-biopage.navigation.group', '');
    config()->set('filament-biopage.navigation.icon', '');
    config()->set('filament-biopage.navigation.sort', 'invalid');
    expect(BioPageResource::getNavigationGroup())->toBe('Bio Pages')
        ->and(BioPageResource::getNavigationIcon())->toBe('heroicon-o-identification')
        ->and(BioPageResource::getNavigationSort())->toBe(20);

    config()->set('filament-biopage.navigation.group', null);
    config()->set('filament-biopage.navigation.icon', null);
    expect(BioPageResource::getNavigationGroup())->toBe('Bio Pages')
        ->and(BioPageResource::getNavigationIcon())->toBe('heroicon-o-identification');
});

it('scopes BioPageResource queries and creation to the active Filament tenant', function (): void {
    $user = User::query()->create(['name' => 'Tenant Owner', 'email' => 'tenant-owner@example.com']);
    $this->actingAs($user);

    $tenant = Tenant::query()->create(['name' => 'Studio A', 'slug' => 'studio-a']);

    $panel = Panel::make()
        ->id('tenanted-biopage')
        ->path('tenanted-biopage')
        ->tenant(Tenant::class)
        ->plugin(FilamentBiopagePlugin::make()->tenantAware(true));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    BioPageResource::observeTenancyModelCreation($panel);

    $mine = BioPage::factory()->create(['handle' => 'mine', 'tenant_id' => (string) $tenant->id]);
    $theirs = BioPage::factory()->create(['handle' => 'theirs', 'tenant_id' => '999']);

    expect(BioPageResource::isScopedToTenant())->toBeTrue()
        ->and(BioPageResource::scopeEloquentQueryToTenant(BioPage::query(), $tenant)->pluck('id')->all())->toBe([$mine->id]);

    $created = BioPage::query()->create([
        'handle' => 'auto-owned',
        'display_name' => 'Auto Owned',
    ]);

    expect($created->tenant_id)->toBe((string) $tenant->id)
        ->and($theirs->tenant_id)->toBe('999');
});
