<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Actions\BuildBioPageQrCodeAction;
use Linkxtr\FilamentBiopage\Qr\BioPageQrUrlBuilder;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\ListBioPages;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\User;
use Linkxtr\QrCode\Support\Environment;
use Symfony\Component\HttpFoundation\StreamedResponse;

use function Pest\Livewire\livewire;

covers(BuildBioPageQrCodeAction::class);

it('configures build biopage qr code action modal with live svg preview, format selector, and configured dimensions', function (): void {
    $page = BioPage::factory()->create(['handle' => 'launch-qr']);
    $action = BuildBioPageQrCodeAction::make()->record($page);

    expect(BuildBioPageQrCodeAction::getDefaultName())->toBe('buildBioPageQrCode')
        ->and($action->getView())->toBe('filament::components.button.index')
        ->and($action->getLabel())->toBe('QR Code')
        ->and($action->getIcon())->toBe('heroicon-o-qr-code')
        ->and($action->getColor())->toBe('gray')
        ->and($action->getModalHeading())->toBe('QR Code: @launch-qr')
        ->and($action->getModalDescription())->toContain('/@launch-qr?src=qr')
        ->and($action->getModalWidth())->toBe('md')
        ->and($action->getModalSubmitActionLabel())->toBe('Download QR Code');

    $schemaComponents = $action->getSchema(Schema::make())?->getComponents() ?? [];
    /** @var Select $formatField */
    $formatField = $schemaComponents[0];

    expect($formatField)->toBeInstanceOf(Select::class)
        ->and($formatField->getName())->toBe('format')
        ->and($formatField->getLabel())->toBe('Export Format')
        ->and($formatField->getOptions())->toBe([
            'svg' => 'SVG (Vector — Print & Signboards)',
            'png' => 'PNG (1024px — Web & Social)',
        ])
        ->and($formatField->getDefaultState())->toBe('svg')
        ->and($formatField->isRequired())->toBeTrue();

    config()->set('filament-biopage.qr.preview_size', 180);
    config()->set('filament-biopage.qr.margin', 4);

    /** @var View $customView */
    $customView = $action->getModalContent();
    $customHtml = $customView->render();

    expect($customHtml)->toContain('<svg')
        ->and($customHtml)->toContain('width="180"')
        ->and($customHtml)->toContain('/@launch-qr?src=qr');

    config()->set('filament-biopage.qr.preview_size', 'invalid');
    config()->set('filament-biopage.qr.margin', 'invalid');

    /** @var View $fallbackView */
    $fallbackView = $action->getModalContent();
    $fallbackHtml = $fallbackView->render();

    $expectedDefaultSvg = BioPageQrUrlBuilder::renderSvgPreview($page, 240, 2);
    expect($fallbackHtml)->toContain('width="240"')
        ->and($fallbackHtml)->toContain($expectedDefaultSvg);
});

it('streams svg and 1024px png downloads with configured dimensions and fallback sizes', function (): void {
    $page = BioPage::factory()->create(['handle' => 'summer-2026']);

    config()->set('filament-biopage.qr.preview_size', 300);
    config()->set('filament-biopage.qr.download_size', 512);
    config()->set('filament-biopage.qr.margin', 3);

    /** @var StreamedResponse $svgResponse */
    $svgResponse = BuildBioPageQrCodeAction::make()
        ->record($page)
        ->call(['data' => ['format' => 'svg']]);

    expect($svgResponse)->toBeInstanceOf(StreamedResponse::class)
        ->and($svgResponse->headers->get('content-type'))->toBe('image/svg+xml')
        ->and($svgResponse->headers->get('content-disposition'))->toContain('qr-biopage-summer-2026.svg');

    ob_start();
    $svgResponse->sendContent();
    $svgBody = (string) ob_get_clean();
    expect($svgBody)->toContain('<svg')->and($svgBody)->toContain('width="300"');

    /** @var StreamedResponse $pngResponse */
    $pngResponse = BuildBioPageQrCodeAction::make()
        ->record($page)
        ->call(['data' => ['format' => 'png']]);

    expect($pngResponse)->toBeInstanceOf(StreamedResponse::class)
        ->and($pngResponse->headers->get('content-type'))->toBe('image/png')
        ->and($pngResponse->headers->get('content-disposition'))->toContain('qr-biopage-summer-2026.png');

    ob_start();
    $pngResponse->sendContent();
    $pngBody = (string) ob_get_clean();
    $customPngInfo = getimagesizefromstring($pngBody);
    expect($pngBody)->toStartWith("\x89PNG")
        ->and($customPngInfo)->toBeArray()
        ->and($customPngInfo[0])->toBe(512);

    config()->set('filament-biopage.qr.preview_size', 'bad');
    config()->set('filament-biopage.qr.download_size', 'bad');
    config()->set('filament-biopage.qr.margin', 'bad');

    /** @var StreamedResponse $defaultSvgFallback */
    $defaultSvgFallback = BuildBioPageQrCodeAction::make()
        ->record($page)
        ->call(['data' => ['format' => 'svg']]);

    ob_start();
    $defaultSvgFallback->sendContent();
    $defaultSvgFallbackBody = (string) ob_get_clean();
    expect($defaultSvgFallbackBody)->toBe(
        BioPageQrUrlBuilder::renderExport($page, 'svg', 240, 2),
    );

    /** @var StreamedResponse $defaultPngResponse */
    $defaultPngResponse = BuildBioPageQrCodeAction::make()
        ->record($page)
        ->call(['data' => ['format' => 'png']]);

    ob_start();
    $defaultPngResponse->sendContent();
    $defaultPngBody = (string) ob_get_clean();
    $defaultPngInfo = getimagesizefromstring($defaultPngBody);
    expect($defaultPngInfo)->toBeArray()->and($defaultPngInfo[0])->toBe(1024);
});

it('falls back to svg when an unrecognized export format is passed', function (): void {
    $page = BioPage::factory()->create(['handle' => 'fallback-fmt']);

    /** @var StreamedResponse $response */
    $response = BuildBioPageQrCodeAction::make()
        ->record($page)
        ->call(['data' => ['format' => 'bmp']]);

    expect($response)->toBeInstanceOf(StreamedResponse::class)
        ->and($response->headers->get('content-type'))->toBe('image/svg+xml')
        ->and($response->headers->get('content-disposition'))->toContain('qr-biopage-fallback-fmt.svg');
});

it('sends a friendly warning notification when png is requested without gd or imagick', function (): void {
    Environment::disableExtension('gd');
    Environment::disableExtension('imagick');

    $page = BioPage::factory()->create(['handle' => 'no-raster']);

    $result = BuildBioPageQrCodeAction::make()
        ->record($page)
        ->call(['data' => ['format' => 'png']]);

    expect($result)->toBeNull();

    Notification::assertNotified('PNG export requires GD or Imagick');
});

it('opens modal and downloads qr code directly from ListBioPages table row action', function (): void {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $this->actingAs($user);

    $page = BioPage::factory()->create(['handle' => 'table-qr']);

    $component = livewire(ListBioPages::class)
        ->assertActionExists(TestAction::make('buildBioPageQrCode')->table($page))
        ->mountAction(TestAction::make('buildBioPageQrCode')->table($page))
        ->assertActionMounted(TestAction::make('buildBioPageQrCode')->table($page));

    expect($component->instance()->getMountedAction()?->getModalHeading())->toBe('QR Code: @table-qr');

    $component
        ->fillForm(['format' => 'svg'])
        ->callMountedAction()
        ->assertFileDownloaded('qr-biopage-table-qr.svg');
});
