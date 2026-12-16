# Changelog

All notable changes to `linkxtr/filament-biopage` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-16

### Added

- Ultra-thin Filament v5 plugin (`FilamentBiopagePlugin`, `FilamentBiopageServiceProvider`) powered by `linkxtr/laravel-biopage`, `linkxtr/filament-links`, and `linkxtr/filament-qrcode`.
- Fluent panel configuration: `bioPages()`, `analytics()`, `navigationGroup()`, `navigationIcon()`, `navigationSort()`, `tenantAware()`, and `tenancyColumn()`.
- Full CRUD `BioPageResource` with live public URL handle preview, minimal theme builder (`primary_color` hex picker + `system`/`light`/`dark` mode), SEO metadata, campaign & retargeting pixel associations, and an ordered `Blocks` repeater supporting all 7 `BlockType` values (`link`, `social`, `contact`, `heading`, `text`, `divider`, `qr_card`) with automatic short-link synchronization via `BioPageManager` and `BioBlockManager`.
- Dedicated `BuildBioPageQrCodeAction` (live SVG preview + SVG/1024px PNG export with GD/Imagick availability guard) and `OpenBioPageAction` (`BioPages::publicUrl()`).
- Four analytics dashboard widgets backed by `BioPages::analytics()`: `BioPageOverviewStatsWidget`, `BioPageViewsTrendChartWidget`, `BioPageBlockPerformanceWidget`, and `BioPageCountryMatrixWidget`.
