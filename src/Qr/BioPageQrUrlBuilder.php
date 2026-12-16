<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Qr;

use Illuminate\Support\Str;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentQrCode\Services\QrCodeRenderer;
use Linkxtr\QrCode\DTOs\Config;
use Linkxtr\QrCode\Support\Environment;

final class BioPageQrUrlBuilder
{
    public static function buildQrUrl(BioPage $page): string
    {
        return BioPages::publicUrl($page, qr: true);
    }

    public static function buildFilename(string $handle, string $format): string
    {
        $bounded = Str::of($handle)
            ->replaceMatches('/[^a-zA-Z0-9_-]+/', '-')
            ->trim('-')
            ->substr(0, 50)
            ->toString();

        return 'qr-biopage-'.($bounded !== '' ? $bounded : 'page').".{$format}";
    }

    public static function supportsPng(): bool
    {
        return Environment::hasExtension('imagick') || Environment::hasExtension('gd');
    }

    public static function renderSvgPreview(BioPage $page, int $size = 240, int $margin = 2): string
    {
        return self::renderExport($page, 'svg', $size, $margin);
    }

    public static function renderExport(BioPage $page, string $format, int $size = 1024, int $margin = 2): string
    {
        $qrUrl = self::buildQrUrl($page);
        $config = new Config;
        $config->setFormat($format);
        $config->setSize($size);
        $config->setMargin($margin);

        /** @var QrCodeRenderer $renderer */
        $renderer = app(QrCodeRenderer::class);

        return $renderer->renderRaw($qrUrl, $config);
    }
}
