<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Tenancy;

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;

final class PanelTenantResolver
{
    public static function isTenantAware(): bool
    {
        return FilamentBiopagePlugin::find()?->isTenantAware() ?? true;
    }

    public static function resolveTenantId(): ?string
    {
        if (! self::isTenantAware()) {
            return null;
        }

        return self::extractTenantKey(Filament::getTenant());
    }

    public static function configuredTenancyColumn(): string
    {
        $pluginColumn = FilamentBiopagePlugin::find()?->getTenancyColumn();

        if (is_string($pluginColumn) && $pluginColumn !== '') {
            return $pluginColumn;
        }

        $column = config('laravel-biopage.tenancy.column');

        return is_string($column) && $column !== '' ? $column : 'tenant_id';
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function scopeQueryToTenant(Builder $query, ?Model $tenant): Builder
    {
        $tenantId = self::extractTenantKey($tenant ?? Filament::getTenant());

        if ($tenantId === null) {
            return $query;
        }

        return $query->where($query->qualifyColumn(self::configuredTenancyColumn()), $tenantId);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function observeCreation(Panel $panel, string $modelClass): void
    {
        if (! self::isTenantAware()) {
            return;
        }

        $modelClass::creating(static function (Model $record) use ($panel): void {
            if (Filament::getCurrentPanel() !== $panel) {
                return;
            }

            $tenantId = self::extractTenantKey(Filament::getTenant());

            if ($tenantId === null) {
                return;
            }

            $column = self::configuredTenancyColumn();
            $current = $record->getAttribute($column);

            if ($current === null || $current === '') {
                $record->setAttribute($column, $tenantId);
            }
        });
    }

    public static function extractTenantKey(?Model $tenant): ?string
    {
        if (! $tenant instanceof Model) {
            return null;
        }

        $key = $tenant->getKey();
        if (! is_scalar($key)) {
            return null;
        }

        $stringKey = (string) $key;

        return $stringKey !== '' ? $stringKey : null;
    }
}
