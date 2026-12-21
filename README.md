# Filament BioPage

[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/Linkxtr/filament-biopage/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/Linkxtr/filament-biopage/actions?query=workflow%3Atests+branch%3Amain)
[![Plumb score](https://plumbphp.dev/badges/linkxtr/filament-biopage/composite.svg)](https://plumbphp.dev/packages/linkxtr/filament-biopage)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.4%20%7C%208.5%20%7C%208.6-blue.svg?style=flat-square)](https://php.net)
[![Laravel Version](https://img.shields.io/badge/Laravel-13-red.svg?style=flat-square)](https://laravel.com)
[![Filament Version](https://img.shields.io/badge/Filament-5-orange.svg?style=flat-square)](https://filamentphp.com)

**Drop-in Filament v5 admin UI for branded Link-in-Bio pages, scannable QR codes, retargeting pixels, and block-level funnel analytics.**

`linkxtr/filament-biopage` is an ultra-thin Filament v5 plugin powered 100% by [`linkxtr/laravel-biopage`](https://github.com/Linkxtr/laravel-biopage), [`linkxtr/filament-links`](https://github.com/Linkxtr/filament-links), and [`linkxtr/filament-qrcode`](https://github.com/Linkxtr/filament-qrcode). Zero duplicated validation or analytics SQL, zero extra database tables — just production-ready Filament resources, actions, and widgets.

---

## Why Use `linkxtr/filament-biopage` vs. Building DIY?

| Capability | Building DIY | `linkxtr/filament-biopage` |
|---|---|---|
| **Handle & URL Safety** | Custom regexes & open-redirect risks | Delegates directly to `HandleValidator` & `SafeUrlValidator` with live public URL preview |
| **7-Block Page Builder** | Fragile JSON forms & broken ordering | Ordered `Blocks` repeater for `link`, `social`, `contact`, `heading`, `text`, `divider`, `qr_card` |
| **Auto Short-Link Sync** | Manual link creation & stale pixels | Every `link` block auto-creates & syncs tracked short links via `BioPageManager` / `BioBlockManager` |
| **QR Attribution (`?src=qr`)** | Ad-hoc QR generation & missing GD guards | Inline `QrCodeColumn` + `BuildBioPageQrCodeAction` modal (vector SVG & 1024px PNG) |
| **Funnel & Geo Analytics** | Slow custom SQL queries | 4 Filament v5 widgets powered by `BioPages::analytics()` (portfolio & per-page) |
| **Multi-Tenancy** | Repeating tenant scopes across resources & widgets | Built-in `->tenantAware()` & `->tenancyColumn()` scoping across every query & widget |

---

## What's Included

### `BioPageResource` (`Linkxtr\Biopage\Models\BioPage`)

- **Profile & Routing:** `handle` with live canonical URL preview (`/@handle`), `display_name`, `bio`, `avatar_url`, `status` (`Published`, `Draft`, `Archived`), optional `campaign_id`, multi-select `pixels` (`LinkPixel` with automatic block short-link pixel sync), and collapsible `seo_title` / `seo_description`.
- **Minimal Theme:** Single accent `primary_color` hex picker (default `#ff5600`) + `mode` (`system`, `light`, `dark`) validated by `ThemeValidator`.
- **Ordered Content Blocks Repeater:** Dynamic per-type fields & validation for all 7 `BlockType` cases:
  - `link` (`label`, `url`, optional `subtitle` — auto-synced with `linkxtr/laravel-links`)
  - `social` (`platform` across all 13 `SocialPlatform` cases, `url`, optional `label`)
  - `contact` (`email`, `phone`, `whatsapp`, `website`, `location`)
  - `heading` (`label`, optional `subtitle`)
  - `text` (optional `label`, `body`)
  - `divider`
  - `qr_card` (optional `label`, `caption`, `size` 120–1024px)
  - Each block supports `is_active`, `starts_at`, `ends_at`, and drag-and-drop ordering.
- **Table & Header Actions:** Inline `?src=qr` `QrCodeColumn`, copyable public URL, `BuildBioPageQrCodeAction`, `OpenBioPageAction`, Publish / Draft status toggle, Edit, and Delete.

### Analytics Dashboard Widgets (`src/Widgets/`)

All 4 widgets work both **portfolio-wide** on your Filament Dashboard and **single-page scoped** when passed a `BioPage $record`:

| Widget | Visualization | Data Source |
|---|---|---|
| `BioPageOverviewStatsWidget` | 4 KPI cards (Total Views + human/bot split, Unique Visitors, QR Scans vs. Direct, Block Clicks + CTR %) | `BioPages::analytics()->summary()` |
| `BioPageViewsTrendChartWidget` | Multi-series daily line chart (`7d` / `30d` / `90d` filter) | `BioPages::analytics()->viewsPerDay()` |
| `BioPageBlockPerformanceWidget` | Top-performing blocks leaderboard with short slugs, QR scans & CTR % | `BioPages::analytics()->blockClickBreakdown()` |
| `BioPageCountryMatrixWidget` | Cross-tab Country × Block attribution table | `BioPages::analytics()->countryByBlockMatrix()` |

---

## Installation

### 1. Install via Composer

```bash
composer require linkxtr/filament-biopage
```

### 2. Publish & Run Migrations

If you have not already published the underlying migrations:

```bash
php artisan vendor:publish --tag="laravel-links-migrations"
php artisan vendor:publish --tag="laravel-biopage-migrations"
php artisan migrate
```

### 3. Register the Plugin on Your Filament Panel

Add `FilamentBiopagePlugin::make()` in your `PanelProvider` (e.g. `app/Providers/Filament/AdminPanelProvider.php`):

```php
use Filament\Panel;
use Filament\PanelProvider;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugin(
                FilamentBiopagePlugin::make()
                    ->bioPages()
                    ->analytics()
                    ->navigationGroup('Marketing')
                    ->navigationIcon('heroicon-o-identification')
                    ->navigationSort(20)
                    ->tenantAware()
                    ->tenancyColumn('tenant_id'),
            );
    }
}
```

### Fluent Plugin Toggles

| Method | Default | Purpose |
|---|---|---|
| `->bioPages(bool $condition = true)` | `true` | Enable/disable `BioPageResource` |
| `->analytics(bool $condition = true)` | `true` | Register all 4 analytics dashboard widgets |
| `->navigationGroup(?string $group = null)` | `null` | Override navigation group (falls back to `config('filament-biopage.navigation.group')`) |
| `->navigationIcon(string\|BackedEnum\|null $icon = null)` | `null` | Override navigation icon (falls back to `config('filament-biopage.navigation.icon')`) |
| `->navigationSort(?int $sort = null)` | `null` | Override navigation sort (falls back to `config('filament-biopage.navigation.sort')`) |
| `->tenantAware(bool $condition = true)` | `true` | Scope resources & widgets to `Filament::getTenant()` |
| `->tenancyColumn(?string $column = null)` | `null` | Override tenant column (falls back to `config('laravel-biopage.tenancy.column')` / `'tenant_id'`) |
| `->tenantKeyAttribute(?string $attribute = null)` | `null` | Override tenant model attribute used as tenant ID (e.g. `'uuid'`; defaults to `$tenant->getKey()`) |

---

## Customization

Publish configuration, views, or translations:

```bash
php artisan vendor:publish --tag="filament-biopage-config"
php artisan vendor:publish --tag="filament-biopage-views"
php artisan vendor:publish --tag="filament-biopage-translations"
```

---

## Testing & Quality Gates

```bash
composer test:lint          # Laravel Pint (strict)
composer test:refactor      # Rector (PHP 8.4)
composer test:types         # PHPStan level:max + Larastan
composer test:type-coverage # Pest 100% type coverage
composer test:unit          # Pest 100% line coverage
composer mutate             # Pest 100% mutation score (--covered-only)
./vendor/bin/pun check --test
```

---

## Linkxtr Open-Source Ecosystem

- [`linkxtr/laravel-biopage`](https://github.com/Linkxtr/laravel-biopage) — Headless branded Link-in-Bio pages, short links, QR codes, pixels & analytics
- [`linkxtr/filament-links`](https://github.com/Linkxtr/filament-links) — Filament v5 plugin for short links, campaigns, retargeting pixels & funnel analytics
- [`linkxtr/filament-qrcode`](https://github.com/Linkxtr/filament-qrcode) — Filament v5 QR code columns, infolist entries, form fields & download actions

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
