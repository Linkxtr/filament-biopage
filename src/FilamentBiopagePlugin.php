<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage;

use BackedEnum;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Linkxtr\FilamentBiopage\Resources\BioPageResource;
use Linkxtr\FilamentBiopage\Widgets\BioPageBlockPerformanceWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageCountryMatrixWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageOverviewStatsWidget;
use Linkxtr\FilamentBiopage\Widgets\BioPageViewsTrendChartWidget;

final class FilamentBiopagePlugin implements Plugin
{
    /** @var array<string, bool> */
    private array $features = [];

    private ?string $navigationGroup = null;

    private string|BackedEnum|null $navigationIcon = null;

    private ?int $navigationSort = null;

    private ?string $tenancyColumn = null;

    private ?string $tenantKeyAttribute = null;

    public static function make(): static
    {
        return app(self::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(self::class)->getId());

        return $plugin;
    }

    public static function find(): ?static
    {
        return self::findForPanel(Filament::getCurrentOrDefaultPanel());
    }

    public static function findForPanel(?Panel $panel): ?static
    {
        $pluginId = app(self::class)->getId();

        if (! $panel instanceof Panel || ! $panel->hasPlugin($pluginId)) {
            return null;
        }

        /** @var static $plugin */
        $plugin = $panel->getPlugin($pluginId);

        return $plugin;
    }

    public function getId(): string
    {
        return 'filament-biopage';
    }

    public function bioPages(bool $condition = true): static
    {
        $this->features['bio_pages'] = $condition;

        return $this;
    }

    public function hasBioPages(): bool
    {
        return $this->features['bio_pages'] ?? true;
    }

    public function analytics(bool $condition = true): static
    {
        $this->features['analytics'] = $condition;

        return $this;
    }

    public function hasAnalytics(): bool
    {
        return $this->features['analytics'] ?? true;
    }

    public function navigationGroup(?string $group = null): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup;
    }

    public function navigationIcon(string|BackedEnum|null $icon = null): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    public function getNavigationIcon(): string|BackedEnum|null
    {
        return $this->navigationIcon;
    }

    public function navigationSort(?int $sort = null): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function tenantAware(bool $condition = true): static
    {
        $this->features['tenant_aware'] = $condition;

        return $this;
    }

    public function isTenantAware(): bool
    {
        return $this->features['tenant_aware'] ?? true;
    }

    public function tenancyColumn(?string $column = null): static
    {
        $this->tenancyColumn = $column;

        return $this;
    }

    public function getTenancyColumn(): ?string
    {
        return $this->tenancyColumn;
    }

    public function tenantKeyAttribute(?string $attribute = null): static
    {
        $this->tenantKeyAttribute = $attribute;

        return $this;
    }

    public function getTenantKeyAttribute(): ?string
    {
        return $this->tenantKeyAttribute;
    }

    public function register(Panel $panel): void
    {
        if ($this->hasBioPages()) {
            $panel->resources([
                BioPageResource::class,
            ]);
        }

        if ($this->hasAnalytics()) {
            $panel->widgets([
                BioPageOverviewStatsWidget::class,
                BioPageViewsTrendChartWidget::class,
                BioPageBlockPerformanceWidget::class,
                BioPageCountryMatrixWidget::class,
            ]);
        }
    }

    public function boot(Panel $panel): void
    {
        if (! $this->hasBioPages() || ! $this->isTenantAware()) {
            return;
        }

        BioPageResource::observeTenancyModelCreation($panel);

        if ($panel->hasTenancy()) {
            BioPageResource::registerTenancyModelGlobalScope($panel);
        }
    }
}
