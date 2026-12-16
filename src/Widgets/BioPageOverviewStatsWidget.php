<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\Biopage\Models\BioPageView;
use Linkxtr\FilamentBiopage\Analytics\BioPageScopeResolver;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

final class BioPageOverviewStatsWidget extends StatsOverviewWidget
{
    public ?BioPage $record = null;

    protected function getHeading(): string
    {
        return BiopageLabels::text('widgets.overview.heading');
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $tenantId = PanelTenantResolver::resolveTenantId();
        $pages = BioPageScopeResolver::targetPages($this->record, $tenantId);
        $analytics = BioPages::analytics();

        $totalViews = 0;
        $qrScans = 0;
        $humanViews = 0;
        $botViews = 0;
        $totalBlockClicks = 0;
        /** @var list<int> $pageIds */
        $pageIds = [];

        foreach ($pages as $page) {
            $pageIds[] = $page->id;
            $summary = $analytics->summary($page, tenantId: $tenantId);
            $totalViews += $summary->totalViews;
            $qrScans += $summary->qrScans;
            $humanViews += $summary->humanViews;
            $botViews += $summary->botViews;
            $totalBlockClicks += $summary->totalBlockClicks;
        }

        $uniqueVisitors = $this->resolveUniqueVisitors($pageIds, $tenantId);
        $directViews = $totalViews - $qrScans;
        $ctr = $totalViews > 0 ? round(($totalBlockClicks / $totalViews) * 100, 2) : 0.0;

        return [
            Stat::make(BiopageLabels::text('widgets.overview.total_views'), number_format($totalViews))
                ->description(BiopageLabels::text('widgets.overview.total_views_desc', [
                    'human' => number_format($humanViews),
                    'bot' => number_format($botViews),
                ]))
                ->color('primary'),
            Stat::make(BiopageLabels::text('widgets.overview.unique_visitors'), number_format($uniqueVisitors))
                ->description(BiopageLabels::text('widgets.overview.unique_visitors_desc'))
                ->color('info'),
            Stat::make(BiopageLabels::text('widgets.overview.qr_scans'), number_format($qrScans))
                ->description(BiopageLabels::text('widgets.overview.qr_scans_desc', [
                    'direct' => number_format($directViews),
                ]))
                ->color('success'),
            Stat::make(BiopageLabels::text('widgets.overview.block_clicks'), number_format($totalBlockClicks))
                ->description(BiopageLabels::text('widgets.overview.block_clicks_desc', [
                    'ctr' => $ctr,
                ]))
                ->color('warning'),
        ];
    }

    /**
     * @param  list<int>  $pageIds
     */
    private function resolveUniqueVisitors(array $pageIds, ?string $tenantId): int
    {
        return BioPageView::applyTenantFilter(BioPageView::query(), $tenantId)
            ->whereIn('bio_page_id', $pageIds)
            ->distinct('ip_hash')
            ->count('ip_hash');
    }
}
