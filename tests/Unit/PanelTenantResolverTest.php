<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\Tenant;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\User;

covers(PanelTenantResolver::class);

it('resolves tenancy awareness and column configuration from plugin or config', function (): void {
    expect(PanelTenantResolver::isTenantAware())->toBeTrue()
        ->and(PanelTenantResolver::configuredTenancyColumn())->toBe('tenant_id');

    config()->set('laravel-biopage.tenancy.column', 'workspace_id');
    expect(PanelTenantResolver::configuredTenancyColumn())->toBe('workspace_id');

    config()->set('laravel-biopage.tenancy.column', '');
    expect(PanelTenantResolver::configuredTenancyColumn())->toBe('tenant_id');

    $user = User::query()->create(['name' => 'Tenancy Check', 'email' => 'tc@example.com']);
    $this->actingAs($user);
    $tenant = Tenant::query()->create(['name' => 'Disabled Tenant', 'slug' => 'disabled-tenant']);

    $panel = Panel::make()
        ->id('non-tenant')
        ->path('non-tenant')
        ->tenant(Tenant::class)
        ->plugin(
            FilamentBiopagePlugin::make()
                ->tenantAware(false)
                ->tenancyColumn('organization_id'),
        );

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    expect(PanelTenantResolver::isTenantAware())->toBeFalse()
        ->and(PanelTenantResolver::configuredTenancyColumn())->toBe('organization_id')
        ->and(PanelTenantResolver::resolveTenantId())->toBeNull();

    $panel->getPlugin('filament-biopage')->tenancyColumn('');
    expect(PanelTenantResolver::configuredTenancyColumn())->toBe('tenant_id');
});

it('falls back to default tenant awareness when plugin is not registered on panel', function (): void {
    $panel = Panel::make()->id('plain')->path('plain');
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(PanelTenantResolver::isTenantAware())->toBeTrue()
        ->and(PanelTenantResolver::resolveTenantId())->toBeNull();
});

it('extracts tenant key and scopes eloquent queries cleanly', function (): void {
    $tenant = Tenant::query()->create(['name' => 'Acme', 'slug' => 'acme']);
    $unsavedTenant = new Tenant(['name' => 'Unsaved', 'slug' => 'unsaved']);
    $emptyStringKeyTenant = new class extends Model
    {
        public function getKey(): string
        {
            return '';
        }
    };
    $nonScalarKeyTenant = new class extends Model
    {
        /** @return array<int, string> */
        public function getKey(): array
        {
            return ['invalid'];
        }
    };

    expect(PanelTenantResolver::extractTenantKey(null))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($unsavedTenant))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($emptyStringKeyTenant))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($nonScalarKeyTenant))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($tenant))->toBe((string) $tenant->getKey());

    BioPage::factory()->create(['handle' => 't1', 'tenant_id' => (string) $tenant->getKey()]);
    BioPage::factory()->create(['handle' => 't2', 'tenant_id' => '999']);

    $unscoped = PanelTenantResolver::scopeQueryToTenant(BioPage::query(), null)->pluck('handle')->all();
    $scoped = PanelTenantResolver::scopeQueryToTenant(BioPage::query(), $tenant)->pluck('handle')->all();

    expect($unscoped)->toBe(['t1', 't2'])
        ->and($scoped)->toBe(['t1']);

    $user = User::query()->create(['name' => 'Tenancy Tester', 'email' => 'tt@example.com']);
    $this->actingAs($user);

    $panel = Panel::make()
        ->id('fallback-tenant-scope')
        ->path('fallback-tenant-scope')
        ->tenant(Tenant::class);

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    expect(PanelTenantResolver::scopeQueryToTenant(BioPage::query(), null)->pluck('handle')->all())->toBe(['t1']);
});

it('resolves active filament tenant id and observes model creation', function (): void {
    $user = User::query()->create(['name' => 'Owner', 'email' => 'owner@example.com']);
    $this->actingAs($user);

    $tenant = Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta']);

    $panel = Panel::make()
        ->id('tenanted')
        ->path('tenanted')
        ->tenant(Tenant::class)
        ->plugin(FilamentBiopagePlugin::make()->tenantAware(true));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    expect(PanelTenantResolver::resolveTenantId())->toBe((string) $tenant->getKey());

    PanelTenantResolver::observeCreation($panel, BioPage::class);

    $autoScoped = BioPage::query()->create([
        'handle' => 'auto-tenant',
        'display_name' => 'Auto Tenant',
    ]);
    $emptyStringScoped = BioPage::query()->create([
        'handle' => 'empty-tenant',
        'display_name' => 'Empty Tenant',
        'tenant_id' => '',
    ]);
    $preScoped = BioPage::query()->create([
        'handle' => 'explicit-tenant',
        'display_name' => 'Explicit Tenant',
        'tenant_id' => 'custom-99',
    ]);

    expect($autoScoped->tenant_id)->toBe((string) $tenant->getKey())
        ->and($emptyStringScoped->tenant_id)->toBe((string) $tenant->getKey())
        ->and($preScoped->tenant_id)->toBe('custom-99');

    Filament::setTenant(null);
    $noTenantPage = BioPage::query()->create([
        'handle' => 'no-tenant',
        'display_name' => 'No Tenant',
    ]);
    expect($noTenantPage->tenant_id)->toBeNull();

    $otherPanel = Panel::make()->id('other')->path('other');
    Filament::registerPanel($otherPanel);
    Filament::setCurrentPanel($otherPanel);
    Filament::setTenant($tenant);

    $otherPanelPage = BioPage::query()->create([
        'handle' => 'other-panel',
        'display_name' => 'Other Panel',
    ]);
    expect($otherPanelPage->tenant_id)->toBeNull();
});

it('does not observe model creation when tenantAware is false', function (): void {
    $user = User::query()->create(['name' => 'No Observe', 'email' => 'no-observe@example.com']);
    $this->actingAs($user);

    $tenant = Tenant::query()->create(['name' => 'Gamma', 'slug' => 'gamma']);

    $panel = Panel::make()
        ->id('no-observe')
        ->path('no-observe')
        ->tenant(Tenant::class)
        ->plugin(FilamentBiopagePlugin::make()->tenantAware(false));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    PanelTenantResolver::observeCreation($panel, BioPage::class);

    $page = BioPage::query()->create([
        'handle' => 'unobserved',
        'display_name' => 'Unobserved',
    ]);

    expect($page->tenant_id)->toBeNull();
});

it('resolves custom tenantKeyAttribute such as uuid and validates extracted scalar non-empty values', function (): void {
    expect(PanelTenantResolver::configuredTenantKeyAttribute())->toBeNull();

    $user = User::query()->create(['name' => 'UUID Owner', 'email' => 'uuid-owner@example.com']);
    $this->actingAs($user);

    $workspace = Tenant::query()->create([
        'uuid' => 'ws-01950000-0000-7000-8000-000000000001',
        'name' => 'Workspace One',
        'slug' => 'workspace-one',
    ]);

    $panel = Panel::make()
        ->id('uuid-tenant')
        ->path('uuid-tenant')
        ->tenant(Tenant::class)
        ->plugin(
            FilamentBiopagePlugin::make()
                ->tenantAware()
                ->tenantKeyAttribute('uuid'),
        );

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($workspace);

    expect(PanelTenantResolver::configuredTenantKeyAttribute())->toBe('uuid')
        ->and(PanelTenantResolver::extractTenantKey($workspace))->toBe('ws-01950000-0000-7000-8000-000000000001')
        ->and(PanelTenantResolver::resolveTenantId())->toBe('ws-01950000-0000-7000-8000-000000000001');

    $nullUuidWorkspace = new Tenant(['name' => 'No UUID', 'slug' => 'no-uuid']);
    $emptyUuidWorkspace = new Tenant(['uuid' => '', 'name' => 'Empty UUID', 'slug' => 'empty-uuid']);
    $nonScalarUuidWorkspace = new class extends Model
    {
        /** @return array<int, string> */
        public function getAttribute($key): mixed
        {
            return $key === 'uuid' ? ['invalid'] : parent::getAttribute($key);
        }
    };

    expect(PanelTenantResolver::extractTenantKey($nullUuidWorkspace))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($emptyUuidWorkspace))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($nonScalarUuidWorkspace))->toBeNull();

    $panel->getPlugin('filament-biopage')->tenantKeyAttribute('');
    expect(PanelTenantResolver::configuredTenantKeyAttribute())->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($workspace))->toBe((string) $workspace->getKey());
});
