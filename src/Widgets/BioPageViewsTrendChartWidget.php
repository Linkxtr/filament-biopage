<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Widgets;

use Filament\Widgets\ChartWidget;
use Linkxtr\Biopage\DTOs\DailyBioViewsPoint;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Analytics\BioPageScopeResolver;
use Linkxtr\FilamentBiopage\Config\PluginConfig;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

final class BioPageViewsTrendChartWidget extends ChartWidget
{
    public ?BioPage $record = null;

    public function getHeading(): string
    {
        return BiopageLabels::text('widgets.trend.heading');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<int, string>
     */
    protected function getFilters(): array
    {
        return [
            7 => BiopageLabels::text('widgets.trend.filter_7'),
            30 => BiopageLabels::text('widgets.trend.filter_30'),
            90 => BiopageLabels::text('widgets.trend.filter_90'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = $this->resolveDaysWindow();
        $tenantId = PanelTenantResolver::resolveTenantId();
        $pages = BioPageScopeResolver::targetPages($this->record, $tenantId);
        $analytics = BioPages::analytics();
        $from = now()->subDays($days)->startOfDay();
        $to = now();

        /** @var array<string, array{totalViews: int, uniqueVisitors: int, qrScans: int}> $byDate */
        $byDate = [];

        foreach ($pages as $page) {
            $points = $analytics->viewsPerDay($page, from: $from, to: $to, tenantId: $tenantId);
            foreach ($points as $point) {
                /** @var DailyBioViewsPoint $point */
                $existing = $byDate[$point->date] ?? ['totalViews' => 0, 'uniqueVisitors' => 0, 'qrScans' => 0];
                $byDate[$point->date] = [
                    'totalViews' => $existing['totalViews'] + $point->totalViews,
                    'uniqueVisitors' => $existing['uniqueVisitors'] + $point->uniqueVisitors,
                    'qrScans' => $existing['qrScans'] + $point->qrScans,
                ];
            }
        }

        ksort($byDate);
        $labels = array_keys($byDate);

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => BiopageLabels::text('widgets.trend.series_views'),
                    'data' => array_column($byDate, 'totalViews'),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                ],
                [
                    'label' => BiopageLabels::text('widgets.trend.series_visitors'),
                    'data' => array_column($byDate, 'uniqueVisitors'),
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.15)',
                ],
                [
                    'label' => BiopageLabels::text('widgets.trend.series_qr'),
                    'data' => array_column($byDate, 'qrScans'),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                ],
            ],
        ];
    }

    private function resolveDaysWindow(): int
    {
        return PluginConfig::resolvePositiveInt(
            $this->filter,
            PluginConfig::positiveInt('filament-biopage.analytics.trend_days', 30),
        );
    }
}
