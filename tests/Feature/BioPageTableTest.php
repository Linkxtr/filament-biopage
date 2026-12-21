<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Linkxtr\Biopage\Enums\BioPageStatus;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\ListBioPages;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Tables\BioPagesTable;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\User;
use Linkxtr\FilamentQrCode\Tables\Columns\QrCodeColumn;
use Linkxtr\Links\Models\LinkCampaign;

use function Pest\Livewire\livewire;

covers(BioPagesTable::class, ListBioPages::class);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $this->actingAs($user);
});

it('lists bio pages with qr column, public url, campaign, status, counts, filters, sorting, and search', function (): void {
    $campaign = LinkCampaign::factory()->create(['name' => 'Creator Launch']);
    $published = BioPage::factory()->create([
        'handle' => 'khaled',
        'display_name' => 'Khaled Sadek',
        'campaign_id' => $campaign->id,
        'status' => BioPageStatus::Published,
        'views_count' => 120,
    ]);
    BioPages::addBlock($published, [
        'type' => BlockType::Link->value,
        'label' => 'Portfolio',
        'url' => 'https://example.com',
    ]);

    $draft = BioPage::factory()->create([
        'handle' => 'draft-creator',
        'display_name' => 'Draft Creator',
        'status' => BioPageStatus::Draft,
        'views_count' => 40,
    ]);
    $archived = BioPage::factory()->create([
        'handle' => 'old-creator',
        'display_name' => 'Old Creator',
        'status' => BioPageStatus::Archived,
        'views_count' => 10,
    ]);

    livewire(ListBioPages::class)
        ->assertSuccessful()
        ->assertActionExists('create')
        ->assertCanSeeTableRecords([$archived, $draft, $published], inOrder: true)
        ->assertTableColumnExists('qr', function (QrCodeColumn $column) use ($published): bool {
            $column->record($published);

            return $column->getLabel() === 'QR'
                && $column->getQrSize() === 44
                && $column->getQrMargin() === 1
                && $column->isPreviewable()
                && $column->isDownloadable()
                && $column->getDownloadFilename() === 'qr-biopage-khaled'
                && str_ends_with((string) $column->getQrPayload(), '/@khaled?src=qr');
        }, $published)
        ->assertTableColumnExists('handle', fn (TextColumn $column): bool => $column->getLabel() === 'Bio Page'
            && $column->isCopyable(BioPages::publicUrl($published))
            && $column->getCopyMessage($published) === 'Public bio page URL copied!'
            && $column->isSearchable()
            && $column->isSortable(), $published)
        ->assertTableColumnStateSet('handle', BioPages::publicUrl($published), $published)
        ->assertTableColumnExists('display_name', fn (TextColumn $column): bool => $column->getLabel() === 'Display Name'
            && $column->isSearchable()
            && $column->isSortable(), $published)
        ->assertTableColumnExists('campaign.name', fn (TextColumn $column): bool => $column->getLabel() === 'Campaign'
            && $column->isBadge()
            && $column->getPlaceholder() === 'Direct'
            && $column->isSortable(), $published)
        ->assertTableColumnExists('status', fn (TextColumn $column): bool => $column->isBadge()
            && $column->formatState(BioPageStatus::Published) === 'Published'
            && $column->getColor(BioPageStatus::Published) === 'success'
            && $column->getColor(BioPageStatus::Draft) === 'warning'
            && $column->getColor(BioPageStatus::Archived) === 'gray'
            && $column->isSortable(), $published)
        ->assertTableColumnExists('blocks_count', fn (TextColumn $column): bool => $column->getLabel() === 'Blocks'
            && $column->isNumeric()
            && $column->isSortable(), $published)
        ->assertTableColumnExists('views_count', fn (TextColumn $column): bool => $column->getLabel() === 'Views'
            && $column->isNumeric()
            && $column->isSortable(), $published)
        ->assertTableFilterExists('status', fn (SelectFilter $filter): bool => count($filter->getOptions()) === count(BioPageStatus::cases()))
        ->assertTableFilterExists('campaign')
        ->assertTableActionExists('buildBioPageQrCode', null, $published)
        ->assertTableActionExists('openBioPage', null, $published)
        ->assertTableActionExists('edit', null, $published)
        ->assertTableBulkActionExists('delete')
        ->assertActionHasLabel(TestAction::make('toggleStatus')->table($published), 'Move to Draft')
        ->assertActionHasIcon(TestAction::make('toggleStatus')->table($published), 'heroicon-o-pause-circle')
        ->assertActionHasColor(TestAction::make('toggleStatus')->table($published), 'warning')
        ->assertActionHasLabel(TestAction::make('toggleStatus')->table($draft), 'Publish')
        ->assertActionHasIcon(TestAction::make('toggleStatus')->table($draft), 'heroicon-o-play-circle')
        ->assertActionHasColor(TestAction::make('toggleStatus')->table($draft), 'success')
        ->searchTable('draft-creator')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published])
        ->searchTable('')
        ->sortTable('views_count', 'desc')
        ->assertCanSeeTableRecords([$published, $draft, $archived], inOrder: true)
        ->filterTable('status', BioPageStatus::Draft->value)
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published])
        ->resetTableFilters()
        ->filterTable('campaign', (string) $campaign->id)
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft]);
});

it('toggles status and deletes bio pages from table row actions', function (): void {
    $page = BioPage::factory()->create([
        'handle' => 'toggle-me',
        'status' => BioPageStatus::Published,
    ]);

    livewire(ListBioPages::class)
        ->callAction(TestAction::make('toggleStatus')->table($page))
        ->assertSuccessful();

    expect($page->refresh()->status)->toBe(BioPageStatus::Draft);
    Notification::assertNotified('Bio page moved to Draft');

    livewire(ListBioPages::class)
        ->callAction(TestAction::make('toggleStatus')->table($page))
        ->assertSuccessful();

    expect($page->refresh()->status)->toBe(BioPageStatus::Published);
    Notification::assertNotified('Bio page Published');

    livewire(ListBioPages::class)
        ->callAction(TestAction::make('delete')->table($page))
        ->assertSuccessful();

    expect(BioPage::query()->find($page->id))->toBeNull();

    $bulkA = BioPage::factory()->create(['handle' => 'bulk-a']);
    $bulkB = BioPage::factory()->create(['handle' => 'bulk-b']);

    livewire(ListBioPages::class)
        ->selectTableRecords([$bulkA->id, $bulkB->id])
        ->callAction(TestAction::make('delete')->table()->bulk())
        ->assertSuccessful();

    expect(BioPage::query()->find($bulkA->id))->toBeNull()
        ->and(BioPage::query()->find($bulkB->id))->toBeNull();
});

it('respects lazy qrCode and campaigns toggles in BioPagesTable', function (): void {
    $qrEnabled = false;
    $campaignsEnabled = false;

    $plugin = FilamentBiopagePlugin::get();
    $plugin
        ->qrCode(static function () use (&$qrEnabled): bool {
            return $qrEnabled;
        })
        ->campaigns(static function () use (&$campaignsEnabled): bool {
            return $campaignsEnabled;
        });

    try {
        $page = BioPage::factory()->create(['handle' => 'toggle-tbl']);

        $hiddenTable = livewire(ListBioPages::class)
            ->assertSuccessful()
            ->assertTableColumnHidden('qr')
            ->assertTableColumnHidden('campaign.name')
            ->assertActionHidden(TestAction::make('buildBioPageQrCode')->table($page));

        expect($hiddenTable->instance()->getTable()->getFilter('campaign'))->toBeNull();

        $qrEnabled = true;
        $campaignsEnabled = true;

        $visibleTable = livewire(ListBioPages::class)
            ->assertSuccessful()
            ->assertTableColumnVisible('qr')
            ->assertTableColumnVisible('campaign.name')
            ->assertActionVisible(TestAction::make('buildBioPageQrCode')->table($page));

        expect($visibleTable->instance()->getTable()->getFilter('campaign'))->not->toBeNull();
    } finally {
        $plugin->qrCode()->campaigns();
    }
});
