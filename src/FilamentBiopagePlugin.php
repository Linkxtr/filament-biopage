<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage;

use BackedEnum;
use Closure;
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

    private bool|Closure $qrCode = true;

    private bool|Closure $campaigns = true;

    private bool|Closure $pixels = true;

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

    /** Enable or disable QR code columns and actions lazily at render time. */
    public function qrCode(bool|Closure $condition = true): static
    {
        $this->qrCode = $condition;

        return $this;
    }

    /** Evaluate whether QR code columns and actions are currently enabled. */
    public function isQrCodeEnabled(): bool
    {
        return $this->evaluateToggle($this->qrCode);
    }

    /** Enable or disable campaign selectors and filters lazily at render time. */
    public function campaigns(bool|Closure $condition = true): static
    {
        $this->campaigns = $condition;

        return $this;
    }

    /** Evaluate whether campaign selectors and filters are currently enabled. */
    public function isCampaignsEnabled(): bool
    {
        return $this->evaluateToggle($this->campaigns);
    }

    /** Enable or disable retargeting pixel selectors lazily at render time. */
    public function pixels(bool|Closure $condition = true): static
    {
        $this->pixels = $condition;

        return $this;
    }

    /** Evaluate whether retargeting pixel selectors are currently enabled. */
    public function isPixelsEnabled(): bool
    {
        return $this->evaluateToggle($this->pixels);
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

    private function evaluateToggle(bool|Closure $condition): bool
    {
        return $condition instanceof Closure ? (bool) $condition() : $condition;
    }
}
