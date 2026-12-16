<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Linkxtr\Biopage\DTOs\CountryBlockMatrixRow;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Analytics\BioPageScopeResolver;
use Linkxtr\FilamentBiopage\Config\PluginConfig;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

final class BioPageCountryMatrixWidget extends TableWidget
{
    public ?BioPage $record = null;

    public function getColumnSpan(): string
    {
        return 'full';
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(BiopageLabels::text('widgets.country.heading'))
            ->records(fn (): array => $this->resolveRows())
            ->columns([
                TextColumn::make('country_code')
                    ->label(BiopageLabels::text('widgets.country.country'))
                    ->badge(),
                TextColumn::make('page_handle')
                    ->label(BiopageLabels::text('widgets.country.page'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('label')
                    ->label(BiopageLabels::text('widgets.country.label'))
                    ->placeholder('—'),
                TextColumn::make('link_slug')
                    ->label(BiopageLabels::text('widgets.country.short_slug'))
                    ->copyable()
                    ->placeholder('—'),
                TextColumn::make('total_clicks')
                    ->label(BiopageLabels::text('widgets.country.clicks'))
                    ->numeric(),
                TextColumn::make('unique_visitors')
                    ->label(BiopageLabels::text('widgets.country.visitors'))
                    ->numeric(),
            ])
            ->paginated(false);
    }

    /**
     * @return array<string, array<string, int|string|null>>
     */
    private function resolveRows(): array
    {
        $tenantId = PanelTenantResolver::resolveTenantId();
        $pages = BioPageScopeResolver::targetPages($this->record, $tenantId);
        $analytics = BioPages::analytics();
        $limit = PluginConfig::positiveInt('filament-biopage.analytics.country_matrix_limit', 20);

        $rows = [];
        foreach ($pages as $page) {
            foreach ($analytics->countryByBlockMatrix($page, tenantId: $tenantId) as $row) {
                /** @var CountryBlockMatrixRow $row */
                $rows[] = [
                    'block_id' => $row->blockId,
                    'country_code' => $row->countryCode,
                    'page_handle' => '@'.$page->handle,
                    'label' => $row->label,
                    'link_slug' => $row->linkSlug,
                    'total_clicks' => $row->totalClicks,
                    'unique_visitors' => $row->uniqueVisitors,
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => [$b['total_clicks'], $a['block_id'], $a['country_code']] <=> [$a['total_clicks'], $b['block_id'], $b['country_code']]);

        $mapped = [];
        foreach (array_slice($rows, 0, $limit) as $row) {
            $key = "{$row['country_code']}:{$row['block_id']}";
            unset($row['block_id']);
            $mapped[$key] = $row;
        }

        return $mapped;
    }
}
