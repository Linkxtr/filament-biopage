<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioBlock;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\Biopage\Models\BioPageView;
use Linkxtr\FilamentBiopage\Analytics\BioPageScopeResolver;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\Tenant;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\User;
use Linkxtr\FilamentBiopage\Widgets\BioPageBlockPerformanceWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageCountryMatrixWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageOverviewStatsWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageViewsTrendChartWidget;
use Linkxtr\Links\Models\LinkClick;

use function Pest\Livewire\livewire;

covers(
    BioPageScopeResolver::class,
    BioPageOverviewStatsWidget::class,
    BioPageViewsTrendChartWidget::class,
    BioPageBlockPerformanceWidget::class,
    BioPageCountryMatrixWidget::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Analyst', 'email' => 'analyst@example.com']);
    $this->actingAs($user);
});

it('renders BioPageOverviewStatsWidget across pages and when scoped to a single BioPage record', function (): void {
    $pageA = BioPage::factory()->create(['handle' => 'alpha']);
    $pageB = BioPage::factory()->create(['handle' => 'beta']);

    /** @var BioBlock $blockA */
    $blockA = BioPages::addBlock($pageA, [
        'type' => BlockType::Link->value,
        'label' => 'Alpha Link',
        'url' => 'https://example.com/a',
    ]);

    BioPageView::factory()->create([
        'bio_page_id' => $pageA->id,
        'ip_hash' => str_repeat('a', 64),
        'is_qr_scan' => true,
        'is_robot' => false,
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageA->id,
        'ip_hash' => str_repeat('b', 64),
        'is_qr_scan' => false,
        'is_robot' => true,
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageB->id,
        'ip_hash' => str_repeat('a', 64),
        'is_qr_scan' => false,
        'is_robot' => false,
    ]);

    LinkClick::factory()->create([
        'link_id' => $blockA->link_id,
        'ip_hash' => str_repeat('a', 64),
        'is_qr_scan' => true,
    ]);

    $portfolioWidget = livewire(BioPageOverviewStatsWidget::class)
        ->assertSuccessful()
        ->assertSee('Bio Page Analytics Overview')
        ->assertSee('Total Views')
        ->assertSee('2 human · 1 bot')
        ->assertSee('Unique Visitors')
        ->assertSee('QR Scans')
        ->assertSee('2 direct views')
        ->assertSee('Block Clicks')
        ->assertSee('CTR: 33.33%');

    /** @var list<Stat> $portfolioStats */
    $portfolioStats = Closure::bind(fn (): array => $this->getStats(), $portfolioWidget->instance(), BioPageOverviewStatsWidget::class)();

    expect($portfolioStats)->toHaveCount(4)
        ->and($portfolioStats[0]->getValue())->toBe('3')
        ->and($portfolioStats[0]->getDescription())->toBe('2 human · 1 bot')
        ->and($portfolioStats[0]->getColor())->toBe('primary')
        ->and($portfolioStats[1]->getValue())->toBe('2')
        ->and($portfolioStats[1]->getDescription())->toBe('Distinct anonymized IP hashes')
        ->and($portfolioStats[1]->getColor())->toBe('info')
        ->and($portfolioStats[2]->getValue())->toBe('1')
        ->and($portfolioStats[2]->getDescription())->toBe('2 direct views')
        ->and($portfolioStats[2]->getColor())->toBe('success')
        ->and($portfolioStats[3]->getValue())->toBe('1')
        ->and($portfolioStats[3]->getDescription())->toBe('CTR: 33.33%')
        ->and($portfolioStats[3]->getColor())->toBe('warning');

    $singleWidget = livewire(BioPageOverviewStatsWidget::class, ['record' => $pageA])
        ->assertSuccessful();
    /** @var list<Stat> $singleStats */
    $singleStats = Closure::bind(fn (): array => $this->getStats(), $singleWidget->instance(), BioPageOverviewStatsWidget::class)();

    expect($singleStats[0]->getValue())->toBe('2')
        ->and($singleStats[1]->getValue())->toBe('2')
        ->and($singleStats[3]->getDescription())->toBe('CTR: 50%');

    $oneViewPage = BioPage::factory()->create(['handle' => 'one-view']);
    $oneBlock = BioPages::addBlock($oneViewPage, [
        'type' => BlockType::Link->value,
        'label' => 'Single',
        'url' => 'https://example.com/one',
    ]);
    BioPageView::factory()->create(['bio_page_id' => $oneViewPage->id]);
    LinkClick::factory()->create(['link_id' => $oneBlock->link_id]);
    $oneViewWidget = livewire(BioPageOverviewStatsWidget::class, ['record' => $oneViewPage]);
    /** @var list<Stat> $oneViewStats */
    $oneViewStats = Closure::bind(fn (): array => $this->getStats(), $oneViewWidget->instance(), BioPageOverviewStatsWidget::class)();
    expect($oneViewStats[3]->getDescription())->toBe('CTR: 100%');

    $emptyPage = BioPage::factory()->create(['handle' => 'empty-views']);
    $emptyWidget = livewire(BioPageOverviewStatsWidget::class, ['record' => $emptyPage]);
    /** @var list<Stat> $emptyStats */
    $emptyStats = Closure::bind(fn (): array => $this->getStats(), $emptyWidget->instance(), BioPageOverviewStatsWidget::class)();
    expect($emptyStats[3]->getDescription())->toBe('CTR: 0%');
});

it('renders BioPageViewsTrendChartWidget datasets, filters, and fallback window', function (): void {
    $pageA = BioPage::factory()->create(['handle' => 'trend-a']);
    $pageB = BioPage::factory()->create(['handle' => 'trend-b']);

    $yesterday = now()->subDay();
    $twoDaysAgo = now()->subDays(2);
    $today = now();

    BioPageView::factory()->create([
        'bio_page_id' => $pageA->id,
        'ip_hash' => str_repeat('1', 64),
        'is_qr_scan' => true,
        'created_at' => $twoDaysAgo,
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageB->id,
        'ip_hash' => str_repeat('2', 64),
        'is_qr_scan' => false,
        'created_at' => $twoDaysAgo,
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageB->id,
        'ip_hash' => str_repeat('7', 64),
        'is_qr_scan' => false,
        'created_at' => $yesterday,
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageA->id,
        'ip_hash' => str_repeat('3', 64),
        'is_qr_scan' => false,
        'created_at' => $today,
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageA->id,
        'ip_hash' => str_repeat('4', 64),
        'is_qr_scan' => false,
        'created_at' => now()->subDays(15),
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageA->id,
        'ip_hash' => str_repeat('5', 64),
        'is_qr_scan' => false,
        'created_at' => now()->startOfDay()->subDays(30)->addHour(),
    ]);
    BioPageView::factory()->create([
        'bio_page_id' => $pageA->id,
        'ip_hash' => str_repeat('6', 64),
        'is_qr_scan' => false,
        'created_at' => now()->startOfDay()->subDays(30)->subHour(),
    ]);

    config()->set('filament-biopage.analytics.trend_days', 0);

    $widget = livewire(BioPageViewsTrendChartWidget::class)
        ->assertSuccessful()
        ->assertSee('Bio Page Views Trend');

    $instance = $widget->instance();
    $type = Closure::bind(fn (): string => $this->getType(), $instance, BioPageViewsTrendChartWidget::class)();
    $filters = Closure::bind(fn (): array => $this->getFilters(), $instance, BioPageViewsTrendChartWidget::class)();
    $data30 = Closure::bind(fn (): array => $this->getData(), $instance, BioPageViewsTrendChartWidget::class)();

    expect($type)->toBe('line')
        ->and($filters)->toBe([
            7 => 'Last 7 days',
            30 => 'Last 30 days',
            90 => 'Last 90 days',
        ])
        ->and($data30['labels'])->toHaveCount(5)
        ->and($data30['datasets'][0]['label'])->toBe('Total Views')
        ->and($data30['datasets'][0]['data'])->toBe([1, 1, 2, 1, 1])
        ->and($data30['datasets'][0]['borderColor'])->toBe('#f59e0b')
        ->and($data30['datasets'][0]['backgroundColor'])->toBe('rgba(245, 158, 11, 0.15)')
        ->and($data30['datasets'][1]['label'])->toBe('Unique Visitors')
        ->and($data30['datasets'][1]['data'])->toBe([1, 1, 2, 1, 1])
        ->and($data30['datasets'][1]['borderColor'])->toBe('#3b82f6')
        ->and($data30['datasets'][1]['backgroundColor'])->toBe('rgba(59, 130, 246, 0.15)')
        ->and($data30['datasets'][2]['label'])->toBe('QR Scans')
        ->and($data30['datasets'][2]['data'])->toBe([0, 0, 1, 0, 0])
        ->and($data30['datasets'][2]['borderColor'])->toBe('#10b981')
        ->and($data30['datasets'][2]['backgroundColor'])->toBe('rgba(16, 185, 129, 0.15)');

    $widget->set('filter', '7')->assertSuccessful();
    $data7 = Closure::bind(fn (): array => $this->getData(), $widget->instance(), BioPageViewsTrendChartWidget::class)();
    expect($data7['labels'])->toBe([
        $twoDaysAgo->toDateString(),
        $yesterday->toDateString(),
        $today->toDateString(),
    ]);

    $widget->set('filter', '0')->assertSuccessful();
    $dataZero = Closure::bind(fn (): array => $this->getData(), $widget->instance(), BioPageViewsTrendChartWidget::class)();
    expect($dataZero['labels'])->toHaveCount(5);
});

it('renders BioPageBlockPerformanceWidget with top clicked blocks, limit, and columns', function (): void {
    $page = BioPage::factory()->create(['handle' => 'creator']);
    BioPageView::factory()->count(4)->create(['bio_page_id' => $page->id]);

    /** @var BioBlock $secondBlock */
    $secondBlock = BioPages::addBlock($page, [
        'type' => BlockType::Link->value,
        'label' => 'Newsletter',
        'url' => 'https://example.com/news',
    ]);
    /** @var BioBlock $topBlock */
    $topBlock = BioPages::addBlock($page, [
        'type' => BlockType::Link->value,
        'label' => 'Hero Course',
        'url' => 'https://example.com/course',
    ]);
    /** @var BioBlock $tieBlock */
    $tieBlock = BioPages::addBlock($page, [
        'type' => BlockType::Link->value,
        'label' => 'Tie Block',
        'url' => 'https://example.com/tie',
    ]);

    LinkClick::factory()->count(2)->create([
        'link_id' => $topBlock->link_id,
        'ip_hash' => str_repeat('a', 64),
        'is_qr_scan' => true,
    ]);
    LinkClick::factory()->create([
        'link_id' => $secondBlock->link_id,
        'ip_hash' => str_repeat('b', 64),
        'is_qr_scan' => false,
    ]);
    LinkClick::factory()->create([
        'link_id' => $tieBlock->link_id,
        'ip_hash' => str_repeat('c', 64),
        'is_qr_scan' => false,
    ]);

    config()->set('filament-biopage.analytics.top_blocks_limit', 1);

    $widget = livewire(BioPageBlockPerformanceWidget::class)
        ->assertSuccessful()
        ->assertSee('Block Click Performance')
        ->assertSee('@creator')
        ->assertSee('Hero Course')
        ->assertDontSee('Newsletter')
        ->assertTableColumnExists('page_handle', fn (TextColumn $column): bool => $column->getLabel() === 'Bio Page' && $column->isBadge())
        ->assertTableColumnExists('label', fn (TextColumn $column): bool => $column->getLabel() === 'Block')
        ->assertTableColumnExists('type', fn (TextColumn $column): bool => $column->getLabel() === 'Type' && $column->isBadge())
        ->assertTableColumnExists('link_slug', fn (TextColumn $column): bool => $column->getLabel() === 'Short Slug' && $column->isCopyable((string) $topBlock->link?->slug))
        ->assertTableColumnExists('total_clicks', fn (TextColumn $column): bool => $column->getLabel() === 'Total Clicks' && $column->isNumeric())
        ->assertTableColumnExists('unique_visitors', fn (TextColumn $column): bool => $column->getLabel() === 'Unique Visitors' && $column->isNumeric())
        ->assertTableColumnExists('qr_scans', fn (TextColumn $column): bool => $column->getLabel() === 'QR Scans' && $column->isNumeric())
        ->assertTableColumnExists('ctr', fn (TextColumn $column): bool => $column->getLabel() === 'CTR');

    $table = $widget->instance()->getTable();
    expect($widget->instance()->getColumnSpan())->toBe('full')
        ->and($table->isPaginated())->toBeFalse()
        ->and($table->getRecords())->toHaveCount(1)
        ->and($table->getRecords()->get($topBlock->id))->toMatchArray([
            'page_handle' => '@creator',
            'label' => 'Hero Course',
            'type' => 'Link Button',
            'link_slug' => $topBlock->link?->slug,
            'total_clicks' => 2,
            'unique_visitors' => 1,
            'qr_scans' => 2,
            'ctr' => '50%',
        ]);

    for ($i = 0; $i < 8; ++$i) {
        BioPages::addBlock($page, [
            'type' => BlockType::Link->value,
            'label' => "Extra {$i}",
            'url' => "https://example.com/extra-{$i}",
        ]);
    }

    config()->set('filament-biopage.analytics.top_blocks_limit', 'invalid');
    $allWidget = livewire(BioPageBlockPerformanceWidget::class, ['record' => $page]);
    $allRecords = $allWidget->instance()->getTable()->getRecords();
    expect($allRecords)->toHaveCount(10)
        ->and(array_slice($allRecords->keys()->all(), 0, 3))->toBe([
            $topBlock->id,
            $secondBlock->id,
            $tieBlock->id,
        ]);
});

it('renders BioPageCountryMatrixWidget backed by countryByBlockMatrix()', function (): void {
    $firstPage = BioPage::factory()->create(['handle' => 'geo-first']);
    /** @var BioBlock $firstPageBlock */
    $firstPageBlock = BioPages::addBlock($firstPage, [
        'type' => BlockType::Link->value,
        'label' => 'First',
        'url' => 'https://example.com/first',
    ]);
    LinkClick::factory()->create([
        'link_id' => $firstPageBlock->link_id,
        'country_code' => 'ZZ',
        'ip_hash' => str_repeat('1', 64),
    ]);

    $page = BioPage::factory()->create(['handle' => 'geo-page']);
    /** @var BioBlock $block */
    $block = BioPages::addBlock($page, [
        'type' => BlockType::Link->value,
        'label' => 'Storefront',
        'url' => 'https://example.com/store',
    ]);
    /** @var BioBlock $secondBlock */
    $secondBlock = BioPages::addBlock($page, [
        'type' => BlockType::Link->value,
        'label' => 'Merch',
        'url' => 'https://example.com/merch',
    ]);

    LinkClick::factory()->count(2)->create([
        'link_id' => $block->link_id,
        'country_code' => 'EG',
        'ip_hash' => str_repeat('c', 64),
    ]);
    LinkClick::factory()->create([
        'link_id' => $block->link_id,
        'country_code' => 'US',
        'ip_hash' => str_repeat('d', 64),
    ]);
    LinkClick::factory()->create([
        'link_id' => $block->link_id,
        'country_code' => 'CA',
        'ip_hash' => str_repeat('e', 64),
    ]);
    LinkClick::factory()->create([
        'link_id' => $secondBlock->link_id,
        'country_code' => 'AA',
        'ip_hash' => str_repeat('f', 64),
    ]);

    config()->set('filament-biopage.analytics.country_matrix_limit', 1);

    $widget = livewire(BioPageCountryMatrixWidget::class)
        ->assertSuccessful()
        ->assertSee('Country × Block Attribution')
        ->assertSee('EG')
        ->assertDontSee('ZZ')
        ->assertSee('@geo-page')
        ->assertSee('Storefront')
        ->assertTableColumnExists('country_code', fn (TextColumn $column): bool => $column->getLabel() === 'Country' && $column->isBadge())
        ->assertTableColumnExists('page_handle', fn (TextColumn $column): bool => $column->getLabel() === 'Bio Page' && $column->isBadge())
        ->assertTableColumnExists('label', fn (TextColumn $column): bool => $column->getLabel() === 'Block')
        ->assertTableColumnExists('link_slug', fn (TextColumn $column): bool => $column->getLabel() === 'Short Slug' && $column->isCopyable((string) $block->link?->slug))
        ->assertTableColumnExists('total_clicks', fn (TextColumn $column): bool => $column->getLabel() === 'Total Clicks' && $column->isNumeric())
        ->assertTableColumnExists('unique_visitors', fn (TextColumn $column): bool => $column->getLabel() === 'Unique Visitors' && $column->isNumeric());

    $table = $widget->instance()->getTable();
    expect($widget->instance()->getColumnSpan())->toBe('full')
        ->and($table->isPaginated())->toBeFalse()
        ->and($table->getRecords()->get("EG:{$block->id}"))->toMatchArray([
            'country_code' => 'EG',
            'page_handle' => '@geo-page',
            'label' => 'Storefront',
            'link_slug' => $block->link?->slug,
            'total_clicks' => 2,
            'unique_visitors' => 1,
        ]);

    $extraCountries = [
        'DE', 'FR', 'GB', 'IN', 'JP', 'KR', 'MA', 'MX', 'NL', 'NO',
        'PL', 'PT', 'QA', 'SA', 'SE', 'SG', 'TR',
    ];
    foreach ($extraCountries as $code) {
        LinkClick::factory()->create([
            'link_id' => $secondBlock->link_id,
            'country_code' => $code,
        ]);
    }

    config()->set('filament-biopage.analytics.country_matrix_limit', 'invalid');
    $allWidget = livewire(BioPageCountryMatrixWidget::class, ['record' => $page]);
    $allRecords = $allWidget->instance()->getTable()->getRecords();
    expect($allRecords)->toHaveCount(20)
        ->and(array_slice($allRecords->keys()->all(), 0, 4))->toBe([
            "EG:{$block->id}",
            "CA:{$block->id}",
            "US:{$block->id}",
            "AA:{$secondBlock->id}",
        ]);
});

it('scopes all analytics widgets to the active Filament tenant when tenantAware is enabled', function (): void {
    $tenant = Tenant::query()->create(['name' => 'Tenant A', 'slug' => 'tenant-a']);
    $panel = Panel::make()
        ->id('analytics-tenant')
        ->path('analytics-tenant')
        ->tenant(Tenant::class)
        ->plugin(FilamentBiopagePlugin::make()->tenantAware(true));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    $mine = BioPage::factory()->create(['handle' => 'mine-bio', 'tenant_id' => (string) $tenant->id]);
    $theirs = BioPage::factory()->create(['handle' => 'theirs-bio', 'tenant_id' => '999']);

    BioPageView::factory()->create(['bio_page_id' => $mine->id, 'tenant_id' => (string) $tenant->id]);
    BioPageView::factory()->count(4)->create(['bio_page_id' => $theirs->id, 'tenant_id' => '999']);

    $widget = livewire(BioPageOverviewStatsWidget::class);
    /** @var list<Stat> $stats */
    $stats = Closure::bind(fn (): array => $this->getStats(), $widget->instance(), BioPageOverviewStatsWidget::class)();

    expect($stats[0]->getValue())->toBe('1');
});

it('returns zero unique visitors when no bio pages exist', function (): void {
    $widget = livewire(BioPageOverviewStatsWidget::class);
    /** @var list<Stat> $stats */
    $stats = Closure::bind(fn (): array => $this->getStats(), $widget->instance(), BioPageOverviewStatsWidget::class)();

    expect($stats[0]->getValue())->toBe('0')
        ->and($stats[1]->getValue())->toBe('0')
        ->and($stats[2]->getValue())->toBe('0')
        ->and($stats[3]->getValue())->toBe('0');
});
