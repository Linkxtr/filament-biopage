<?php

declare(strict_types=1);

use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Qr\BioPageQrUrlBuilder;
use Linkxtr\QrCode\Support\Environment;

covers(BioPageQrUrlBuilder::class);

it('builds qr url using laravel-biopage canonical url builder', function (): void {
    $page = BioPage::factory()->create(['handle' => 'khaled']);

    expect(BioPageQrUrlBuilder::buildQrUrl($page))->toEndWith('/@khaled?src=qr');

    config()->set('laravel-biopage.base_url', 'https://bio.example.com');
    config()->set('laravel-biopage.prefix', '');
    expect(BioPageQrUrlBuilder::buildQrUrl($page))->toBe('https://bio.example.com/khaled?src=qr');
});

it('sanitizes handles and enforces 50-char filename cap', function (): void {
    expect(BioPageQrUrlBuilder::buildFilename('khaled.sadek', 'svg'))->toBe('qr-biopage-khaled-sadek.svg')
        ->and(BioPageQrUrlBuilder::buildFilename('///', 'png'))->toBe('qr-biopage-page.png')
        ->and(BioPageQrUrlBuilder::buildFilename('---', 'svg'))->toBe('qr-biopage-page.svg');

    $long = str_repeat('a', 80);
    $filename = BioPageQrUrlBuilder::buildFilename($long, 'png');
    expect($filename)->toBe('qr-biopage-'.str_repeat('a', 50).'.png');
});

it('checks png extension availability and renders svg/png exports', function (): void {
    $page = BioPage::factory()->create(['handle' => 'studio']);

    expect(BioPageQrUrlBuilder::supportsPng())->toBeTrue();

    Environment::disableExtension('gd');
    Environment::disableExtension('imagick');
    expect(BioPageQrUrlBuilder::supportsPng())->toBeFalse();

    Environment::clearMocks();

    $svg = BioPageQrUrlBuilder::renderSvgPreview($page, 220, 3);
    $zeroMarginSvg = BioPageQrUrlBuilder::renderSvgPreview($page, 220, 0);
    expect($svg)->toContain('<svg')
        ->and($svg)->toContain('width="220"')
        ->and($svg)->not->toBe($zeroMarginSvg);

    $png = BioPageQrUrlBuilder::renderExport($page, 'png', 256, 2);
    $info = getimagesizefromstring($png);
    expect($png)->toStartWith("\x89PNG")
        ->and($info)->toBeArray()
        ->and($info[0])->toBe(256);
});
