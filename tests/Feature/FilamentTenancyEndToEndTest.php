<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Panel;
use Filament\Tables\Filters\SelectFilter;
use Linkxtr\Biopage\Enums\BioPageStatus;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Enums\ThemeMode;
use Linkxtr\Biopage\Models\BioBlock;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Resources\BioPageResource;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\CreateBioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\EditBioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\ListBioPages;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas\BioPageForm;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Tables\BioPagesTable;
use Linkxtr\FilamentBiopage\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\FakeTenant;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\User;
use Linkxtr\Links\Models\LinkCampaign;
use Linkxtr\Links\Models\LinkPixel;

use function Pest\Livewire\livewire;

covers(
    FilamentBiopagePlugin::class,
    BioPageResource::class,
    ScopesToPluginTenant::class,
    PanelTenantResolver::class,
    BioPageForm::class,
    BioPagesTable::class,
    CreateBioPage::class,
    EditBioPage::class,
    ListBioPages::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Tenant Admin', 'email' => 'tenant-admin@example.com']);
    $this->actingAs($user);
});

it('boots tenancy observer and global scope from plugin boot hook only when bioPages and tenantAware are enabled', function (): void {
    $tenant = FakeTenant::query()->create(['name' => 'Hook Tenant', 'slug' => 'hook-tenant']);

    $singleTenantPlugin = FilamentBiopagePlugin::make();
    $singleTenantPanel = Panel::make()
        ->id('boot-single-tenant')
        ->path('boot-single-tenant')
        ->plugin($singleTenantPlugin);

    Filament::registerPanel($singleTenantPanel);
    Filament::setCurrentPanel($singleTenantPanel);
    $singleTenantPlugin->boot($singleTenantPanel);

    expect(BioPage::hasGlobalScope($singleTenantPanel->getTenancyScopeName()))->toBeFalse();

    $disabledBioPagesPlugin = FilamentBiopagePlugin::make()->bioPages(false)->tenantAware(true);
    $disabledBioPagesPanel = Panel::make()
        ->id('boot-no-biopages')
        ->path('boot-no-biopages')
        ->tenant(FakeTenant::class, slugAttribute: 'slug')
        ->plugin($disabledBioPagesPlugin);

    Filament::registerPanel($disabledBioPagesPanel);
    Filament::setCurrentPanel($disabledBioPagesPanel);
    Filament::setTenant($tenant);
    $disabledBioPagesPlugin->boot($disabledBioPagesPanel);

    $noBioPagesCreated = BioPage::query()->create(['handle' => 'boot-no-biopages', 'display_name' => 'No BioPages']);
    expect($noBioPagesCreated->tenant_id)->toBeNull()
        ->and(BioPage::hasGlobalScope($disabledBioPagesPanel->getTenancyScopeName()))->toBeFalse();

    // Non-default panel with tenantAware(false) while default admin panel stays tenantAware(true)
    $nonAwarePlugin = FilamentBiopagePlugin::make()->tenantAware(false);
    $nonAwarePanel = Panel::make()
        ->id('boot-non-aware')
        ->path('boot-non-aware')
        ->tenant(FakeTenant::class, slugAttribute: 'slug')
        ->plugin($nonAwarePlugin);

    Filament::registerPanel($nonAwarePanel);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $nonAwarePlugin->boot($nonAwarePanel);
    BioPageResource::observeTenancyModelCreation($nonAwarePanel);
    BioPageResource::registerTenancyModelGlobalScope($nonAwarePanel);

    expect(PanelTenantResolver::isTenantAware($nonAwarePanel))->toBeFalse()
        ->and(BioPage::hasGlobalScope($nonAwarePanel->getTenancyScopeName()))->toBeFalse();

    Filament::setCurrentPanel($nonAwarePanel);
    Filament::setTenant($tenant);
    $nonAwareCreated = BioPage::query()->create(['handle' => 'boot-non-aware', 'display_name' => 'Non Aware']);
    expect($nonAwareCreated->tenant_id)->toBeNull();

    // Enabled tenanted panel booted directly via plugin->boot() without panel->boot()
    $enabledPlugin = FilamentBiopagePlugin::make();
    $enabledPanel = Panel::make()
        ->id('boot-enabled-tenant')
        ->path('boot-enabled-tenant')
        ->tenant(FakeTenant::class, slugAttribute: 'slug')
        ->plugin($enabledPlugin);

    Filament::registerPanel($enabledPanel);
    Filament::setCurrentPanel($enabledPanel);
    Filament::setTenant($tenant);
    $enabledPlugin->boot($enabledPanel);

    $otherTenantPage = BioPage::factory()->create(['handle' => 'boot-other-tenant', 'tenant_id' => '999']);
    $autoScopedPage = BioPage::query()->create(['handle' => 'boot-auto-tenant', 'display_name' => 'Boot Auto Tenant']);

    expect(FilamentBiopagePlugin::findForPanel($enabledPanel))->toBe($enabledPlugin)
        ->and(FilamentBiopagePlugin::findForPanel(null))->toBeNull()
        ->and($autoScopedPage->tenant_id)->toBe((string) $tenant->getKey())
        ->and(BioPage::hasGlobalScope($enabledPanel->getTenancyScopeName()))->toBeTrue()
        ->and(BioPage::query()->pluck('id')->all())->toBe([$autoScopedPage->id])
        ->and($otherTenantPage->tenant_id)->toBe('999');
});

it('isolates BioPage, BioBlock, synced Link, and Campaign/Pixel selects end-to-end under Filament v5 panel tenancy', function (): void {
    $tenantA = FakeTenant::query()->create(['name' => 'Tenant Alpha', 'slug' => 'tenant-alpha']);
    $tenantB = FakeTenant::query()->create(['name' => 'Tenant Beta', 'slug' => 'tenant-beta']);

    $campaignA = LinkCampaign::factory()->create([
        'name' => 'Alpha Launch',
        'tenant_id' => (string) $tenantA->getKey(),
    ]);
    $campaignB = LinkCampaign::factory()->create([
        'name' => 'Beta Launch',
        'tenant_id' => (string) $tenantB->getKey(),
    ]);

    $pixelA = LinkPixel::factory()->create([
        'name' => 'Alpha Pixel',
        'tenant_id' => (string) $tenantA->getKey(),
    ]);
    $pixelB = LinkPixel::factory()->create([
        'name' => 'Beta Pixel',
        'tenant_id' => (string) $tenantB->getKey(),
    ]);

    $panel = Filament::getPanel('tenanted');
    Filament::setCurrentPanel($panel);
    $panel->boot();
    Filament::setTenant($tenantA);

    // 1. CreateBioPage scopes campaign_id & pixels selects and rejects cross-tenant IDs
    livewire(CreateBioPage::class)
        ->assertSuccessful()
        ->assertFormFieldExists('campaign_id', static function (Select $field) use ($campaignA, $campaignB): bool {
            $options = $field->getOptions();

            return array_key_exists($campaignA->id, $options)
                && ! array_key_exists($campaignB->id, $options);
        })
        ->assertFormFieldExists('pixels', static function (Select $field) use ($pixelA, $pixelB): bool {
            $options = $field->getOptions();

            return array_key_exists($pixelA->id, $options)
                && ! array_key_exists($pixelB->id, $options);
        })
        ->fillForm([
            'handle' => 'alpha-forged',
            'display_name' => 'Forged Attempt',
            'campaign_id' => $campaignB->id,
            'pixels' => [$pixelB->id],
        ])
        ->call('create')
        ->assertHasFormErrors(['campaign_id', 'pixels.0']);

    // 2. CreateBioPage creates BioPage + BioBlock + synced Link under Tenant A
    livewire(CreateBioPage::class)
        ->fillForm([
            'handle' => 'alpha-creator',
            'display_name' => 'Alpha Creator',
            'status' => BioPageStatus::Published->value,
            'campaign_id' => $campaignA->id,
            'pixels' => [$pixelA->id],
            'theme' => [
                'primary_color' => '#112233',
                'mode' => ThemeMode::Dark->value,
            ],
            'blocks' => [
                [
                    'type' => BlockType::Link->value,
                    'label' => 'Alpha Link',
                    'url' => 'https://example.com/alpha',
                    'is_active' => true,
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var BioPage $pageA */
    $pageA = BioPage::query()->where('handle', 'alpha-creator')->firstOrFail();

    expect($pageA->tenant_id)->toBe((string) $tenantA->getKey())
        ->and($pageA->campaign_id)->toBe($campaignA->id)
        ->and($pageA->pixels()->pluck('link_pixels.id')->all())->toBe([$pixelA->id]);

    /** @var BioBlock $blockA */
    $blockA = $pageA->blocks()->firstOrFail();
    expect($blockA->bio_page_id)->toBe($pageA->id)
        ->and($blockA->link)->not->toBeNull()
        ->and($blockA->link?->tenant_id)->toBe((string) $tenantA->getKey())
        ->and($blockA->link?->campaign_id)->toBe($campaignA->id)
        ->and($blockA->link?->pixels()->pluck('link_pixels.id')->all())->toBe([$pixelA->id]);

    // 3. Switch to Tenant B and create a separate BioPage via CreateBioPage
    Filament::setTenant($tenantB);

    livewire(CreateBioPage::class)
        ->fillForm([
            'handle' => 'beta-creator',
            'display_name' => 'Beta Creator',
            'status' => BioPageStatus::Published->value,
            'campaign_id' => $campaignB->id,
            'pixels' => [$pixelB->id],
            'blocks' => [
                [
                    'type' => BlockType::Link->value,
                    'label' => 'Beta Link',
                    'url' => 'https://example.com/beta',
                    'is_active' => true,
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var BioPage $pageB */
    $pageB = BioPage::query()->where('handle', 'beta-creator')->firstOrFail();

    expect($pageB->tenant_id)->toBe((string) $tenantB->getKey())
        ->and($pageB->blocks()->firstOrFail()->link?->tenant_id)->toBe((string) $tenantB->getKey());

    // 4. ListBioPages isolates records and campaign filter options between Tenant B and Tenant A
    livewire(ListBioPages::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$pageB])
        ->assertCanNotSeeTableRecords([$pageA])
        ->assertTableFilterExists('campaign', static function (SelectFilter $filter) use ($campaignA, $campaignB): bool {
            $ids = $filter->getRelationshipQuery()?->pluck('id')->all() ?? [];

            return in_array($campaignB->id, $ids, true)
                && ! in_array($campaignA->id, $ids, true);
        });

    Filament::setTenant($tenantA);

    livewire(ListBioPages::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$pageA])
        ->assertCanNotSeeTableRecords([$pageB])
        ->assertTableFilterExists('campaign', static function (SelectFilter $filter) use ($campaignA, $campaignB): bool {
            $ids = $filter->getRelationshipQuery()?->pluck('id')->all() ?? [];

            return in_array($campaignA->id, $ids, true)
                && ! in_array($campaignB->id, $ids, true);
        })
        ->filterTable('campaign', (string) $campaignA->id)
        ->assertCanSeeTableRecords([$pageA]);

    // 5. EditBioPage allows Tenant A to edit Tenant A's page, isolates selects, and preserves tenant on new blocks/links
    livewire(EditBioPage::class, ['record' => $pageA->getRouteKey()])
        ->assertSuccessful()
        ->assertFormSet([
            'handle' => 'alpha-creator',
            'display_name' => 'Alpha Creator',
            'campaign_id' => $campaignA->id,
            'pixels' => [$pixelA->id],
        ])
        ->fillForm([
            'handle' => 'alpha-creator',
            'display_name' => 'Alpha Forged',
            'campaign_id' => $campaignB->id,
            'pixels' => [$pixelB->id],
        ])
        ->call('save')
        ->assertHasFormErrors(['campaign_id', 'pixels.0']);

    livewire(EditBioPage::class, ['record' => $pageA->getRouteKey()])
        ->fillForm([
            'handle' => 'alpha-creator',
            'display_name' => 'Alpha Creator Updated',
            'campaign_id' => $campaignA->id,
            'pixels' => [$pixelA->id],
            'blocks' => [
                [
                    'id' => $blockA->id,
                    'type' => BlockType::Link->value,
                    'label' => 'Alpha Link Updated',
                    'url' => 'https://example.com/alpha-v2',
                ],
                [
                    'type' => BlockType::Link->value,
                    'label' => 'Alpha Second Link',
                    'url' => 'https://example.com/alpha-2',
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $pageA->refresh();
    $secondBlock = $pageA->blocks()->where('label', 'Alpha Second Link')->firstOrFail();

    expect($pageA->tenant_id)->toBe((string) $tenantA->getKey())
        ->and($pageA->display_name)->toBe('Alpha Creator Updated')
        ->and($secondBlock->link)->not->toBeNull()
        ->and($secondBlock->link?->tenant_id)->toBe((string) $tenantA->getKey())
        ->and($secondBlock->link?->campaign_id)->toBe($campaignA->id)
        ->and($secondBlock->link?->pixels()->pluck('link_pixels.id')->all())->toBe([$pixelA->id]);

    // 6. Cross-tenant EditBioPage access is blocked for Tenant B (Livewire + HTTP route)
    Filament::setTenant($tenantB);

    livewire(EditBioPage::class, ['record' => $pageA->getRouteKey()])
        ->assertNotFound();

    $this->get('/tenanted/tenant-beta/bio-pages/'.$pageA->getRouteKey().'/edit')
        ->assertNotFound();

    $this->get('/tenanted/tenant-alpha/bio-pages')
        ->assertSuccessful()
        ->assertSee('Alpha Creator Updated')
        ->assertDontSee('Beta Creator');
});

it('keeps single-tenant panel BioPage creation working without a tenant', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant(null);

    livewire(CreateBioPage::class)
        ->fillForm([
            'handle' => 'single-tenant-page',
            'display_name' => 'Single Tenant Page',
            'blocks' => [],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = BioPage::query()->where('handle', 'single-tenant-page')->firstOrFail();

    expect($page->tenant_id)->toBeNull();
});

it('stores tenantKeyAttribute uuid across BioPage, synced Link, and Filament v5 Livewire isolation', function (): void {
    $workspaceA = FakeTenant::query()->create([
        'uuid' => '01950000-0000-7000-8000-0000000000aa',
        'name' => 'Workspace Alpha',
        'slug' => 'workspace-alpha',
    ]);
    $workspaceB = FakeTenant::query()->create([
        'uuid' => '01950000-0000-7000-8000-0000000000bb',
        'name' => 'Workspace Beta',
        'slug' => 'workspace-beta',
    ]);

    $campaignA = LinkCampaign::factory()->create([
        'name' => 'Workspace Alpha Campaign',
        'tenant_id' => $workspaceA->uuid,
    ]);
    $campaignB = LinkCampaign::factory()->create([
        'name' => 'Workspace Beta Campaign',
        'tenant_id' => $workspaceB->uuid,
    ]);

    $pixelA = LinkPixel::factory()->create([
        'name' => 'Workspace Alpha Pixel',
        'tenant_id' => $workspaceA->uuid,
    ]);
    $pixelB = LinkPixel::factory()->create([
        'name' => 'Workspace Beta Pixel',
        'tenant_id' => $workspaceB->uuid,
    ]);

    /** @var FilamentBiopagePlugin $plugin */
    $plugin = Filament::getPanel('tenanted')->getPlugin('filament-biopage');
    $plugin->tenantAware()->tenantKeyAttribute('uuid');

    $panel = Filament::getPanel('tenanted');
    Filament::setCurrentPanel($panel);
    $panel->boot();

    try {
        Filament::setTenant($workspaceA);

        livewire(CreateBioPage::class)
            ->assertFormFieldExists('campaign_id', static function (Select $field) use ($campaignA, $campaignB): bool {
                $options = $field->getOptions();

                return array_key_exists($campaignA->id, $options)
                    && ! array_key_exists($campaignB->id, $options);
            })
            ->assertFormFieldExists('pixels', static function (Select $field) use ($pixelA, $pixelB): bool {
                $options = $field->getOptions();

                return array_key_exists($pixelA->id, $options)
                    && ! array_key_exists($pixelB->id, $options);
            })
            ->fillForm([
                'handle' => 'ws-alpha-page',
                'display_name' => 'Workspace Alpha Page',
                'status' => BioPageStatus::Published->value,
                'campaign_id' => $campaignA->id,
                'pixels' => [$pixelA->id],
                'blocks' => [
                    [
                        'type' => BlockType::Link->value,
                        'label' => 'Workspace Alpha Link',
                        'url' => 'https://example.com/ws-alpha',
                        'is_active' => true,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        /** @var BioPage $pageA */
        $pageA = BioPage::query()->where('handle', 'ws-alpha-page')->firstOrFail();

        expect($pageA->tenant_id)->toBe($workspaceA->uuid)
            ->and($pageA->tenant_id)->not->toBe((string) $workspaceA->getKey())
            ->and($pageA->blocks()->firstOrFail()->link?->tenant_id)->toBe($workspaceA->uuid);

        Filament::setTenant($workspaceB);

        livewire(CreateBioPage::class)
            ->fillForm([
                'handle' => 'ws-beta-page',
                'display_name' => 'Workspace Beta Page',
                'status' => BioPageStatus::Published->value,
                'campaign_id' => $campaignB->id,
                'pixels' => [$pixelB->id],
                'blocks' => [
                    [
                        'type' => BlockType::Link->value,
                        'label' => 'Workspace Beta Link',
                        'url' => 'https://example.com/ws-beta',
                        'is_active' => true,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        /** @var BioPage $pageB */
        $pageB = BioPage::query()->where('handle', 'ws-beta-page')->firstOrFail();

        expect($pageB->tenant_id)->toBe($workspaceB->uuid)
            ->and($pageB->blocks()->firstOrFail()->link?->tenant_id)->toBe($workspaceB->uuid);

        livewire(ListBioPages::class)
            ->assertCanSeeTableRecords([$pageB])
            ->assertCanNotSeeTableRecords([$pageA]);

        livewire(EditBioPage::class, ['record' => $pageA->getRouteKey()])
            ->assertNotFound();

        Filament::setTenant($workspaceA);

        livewire(ListBioPages::class)
            ->assertCanSeeTableRecords([$pageA])
            ->assertCanNotSeeTableRecords([$pageB]);

        livewire(EditBioPage::class, ['record' => $pageA->getRouteKey()])
            ->assertSuccessful()
            ->fillForm([
                'handle' => 'ws-alpha-page',
                'display_name' => 'Workspace Alpha Updated',
                'blocks' => [
                    [
                        'type' => BlockType::Link->value,
                        'label' => 'Workspace Alpha New Link',
                        'url' => 'https://example.com/ws-alpha-new',
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $pageA->refresh();
        $newLinkBlock = $pageA->blocks()->where('label', 'Workspace Alpha New Link')->firstOrFail();

        expect($pageA->tenant_id)->toBe($workspaceA->uuid)
            ->and($newLinkBlock->link?->tenant_id)->toBe($workspaceA->uuid);
    } finally {
        $plugin->tenantKeyAttribute();
    }
});
