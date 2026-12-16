<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Navigation Settings
    |--------------------------------------------------------------------------
    |
    | Default navigation group, icon, and sort order for Filament BioPage
    | resources. Can be overridden fluently per panel via FilamentBiopagePlugin.
    |
    */
    'navigation' => [
        'group' => env('FILAMENT_BIOPAGE_NAVIGATION_GROUP', 'Bio Pages'),
        'icon' => env('FILAMENT_BIOPAGE_NAVIGATION_ICON', 'heroicon-o-identification'),
        'sort' => (int) env('FILAMENT_BIOPAGE_NAVIGATION_SORT', 20),
    ],

    /*
    |--------------------------------------------------------------------------
    | QR Code Builder Defaults
    |--------------------------------------------------------------------------
    |
    | Preview and export defaults used by BioPagesTable's QrCodeColumn and
    | BuildBioPageQrCodeAction modal.
    |
    */
    'qr' => [
        'preview_size' => (int) env('FILAMENT_BIOPAGE_QR_PREVIEW_SIZE', 240),
        'download_size' => (int) env('FILAMENT_BIOPAGE_QR_DOWNLOAD_SIZE', 1024),
        'margin' => (int) env('FILAMENT_BIOPAGE_QR_MARGIN', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics Widgets
    |--------------------------------------------------------------------------
    |
    | Default time windows and limits for the Filament BioPage widgets.
    |
    */
    'analytics' => [
        'trend_days' => (int) env('FILAMENT_BIOPAGE_ANALYTICS_TREND_DAYS', 30),
        'top_blocks_limit' => (int) env('FILAMENT_BIOPAGE_TOP_BLOCKS_LIMIT', 10),
        'country_matrix_limit' => (int) env('FILAMENT_BIOPAGE_COUNTRY_MATRIX_LIMIT', 20),
    ],
];
