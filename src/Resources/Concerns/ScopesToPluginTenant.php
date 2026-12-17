<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\Concerns;

use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;
use UnitEnum;

trait ScopesToPluginTenant
{
    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $pluginGroup = FilamentBiopagePlugin::find()?->getNavigationGroup();

        if ($pluginGroup !== null) {
            return $pluginGroup;
        }

        $configured = config('filament-biopage.navigation.group');

        return is_string($configured) && $configured !== ''
            ? $configured
            : BiopageLabels::text('navigation.group');
    }

    public static function isScopedToTenant(): bool
    {
        return PanelTenantResolver::isTenantAware();
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public static function scopeEloquentQueryToTenant(Builder $query, ?Model $tenant): Builder
    {
        return PanelTenantResolver::scopeQueryToTenant($query, $tenant);
    }

    public static function observeTenancyModelCreation(Panel $panel): void
    {
        PanelTenantResolver::observeCreation($panel, static::getModel());
    }

    public static function registerTenancyModelGlobalScope(Panel $panel): void
    {
        if (! PanelTenantResolver::isTenantAware($panel)) {
            return;
        }

        parent::registerTenancyModelGlobalScope($panel);
    }
}
