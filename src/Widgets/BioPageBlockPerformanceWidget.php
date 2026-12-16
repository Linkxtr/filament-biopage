<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Linkxtr\Biopage\DTOs\BlockClickBreakdownRow;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Analytics\BioPageScopeResolver;
use Linkxtr\FilamentBiopage\Config\PluginConfig;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

final class BioPageBlockPerformanceWidget extends TableWidget
{
    public ?BioPage $record = null;

    public function getColumnSpan(): string
    {
        return 'full';
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(BiopageLabels::text('widgets.blocks.heading'))
            ->records(fn (): array => $this->resolveRows())
            ->columns([
                TextColumn::make('page_handle')
                    ->label(BiopageLabels::text('widgets.blocks.page'))
                    ->badge(),
                TextColumn::make('label')
                    ->label(BiopageLabels::text('widgets.blocks.label'))
                    ->placeholder('—'),
                TextColumn::make('type')
                    ->label(BiopageLabels::text('widgets.blocks.type'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('link_slug')
                    ->label(BiopageLabels::text('widgets.blocks.short_slug'))
                    ->copyable()
                    ->placeholder('—'),
                TextColumn::make('total_clicks')
                    ->label(BiopageLabels::text('widgets.blocks.clicks'))
                    ->numeric(),
                TextColumn::make('unique_visitors')
                    ->label(BiopageLabels::text('widgets.blocks.visitors'))
                    ->numeric(),
                TextColumn::make('qr_scans')
                    ->label(BiopageLabels::text('widgets.blocks.qr_scans'))
                    ->numeric(),
                TextColumn::make('ctr')
                    ->label(BiopageLabels::text('widgets.blocks.ctr')),
            ])
            ->paginated(false);
    }

    /**
     * @return array<int, array<string, int|string|null>>
     */
    private function resolveRows(): array
    {
        $tenantId = PanelTenantResolver::resolveTenantId();
        $pages = BioPageScopeResolver::targetPages($this->record, $tenantId);
        $analytics = BioPages::analytics();
        $limit = PluginConfig::positiveInt('filament-biopage.analytics.top_blocks_limit', 10);

        $rows = [];
        foreach ($pages as $page) {
            foreach ($analytics->blockClickBreakdown($page, tenantId: $tenantId) as $row) {
                /** @var BlockClickBreakdownRow $row */
                $typeLabel = BlockType::from($row->type)->label();
                $rows[] = [
                    'block_id' => $row->blockId,
                    'page_handle' => '@'.$page->handle,
                    'label' => $row->label,
                    'type' => $typeLabel,
                    'link_slug' => $row->linkSlug,
                    'total_clicks' => $row->totalClicks,
                    'unique_visitors' => $row->uniqueVisitors,
                    'qr_scans' => $row->qrScans,
                    'ctr' => "{$row->ctrPercentage}%",
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => [$b['total_clicks'], $a['block_id']] <=> [$a['total_clicks'], $b['block_id']]);

        $mapped = [];
        foreach (array_slice($rows, 0, $limit) as $row) {
            /** @var int $key */
            $key = $row['block_id'];
            unset($row['block_id']);
            $mapped[$key] = $row;
        }

        return $mapped;
    }
}
