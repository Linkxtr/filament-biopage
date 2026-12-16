<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFacade;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Config\PluginConfig;
use Linkxtr\FilamentBiopage\Qr\BioPageQrUrlBuilder;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BuildBioPageQrCodeAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label(BiopageLabels::text('actions.qr.label'));
        $this->icon('heroicon-o-qr-code');
        $this->color('gray');
        $this->modalHeading(static fn (BioPage $record): string => BiopageLabels::text('actions.qr.modal_heading', ['handle' => $record->handle]));
        $this->modalDescription(static fn (BioPage $record): string => BioPageQrUrlBuilder::buildQrUrl($record));
        $this->modalWidth('md');
        $this->modalSubmitActionLabel(BiopageLabels::text('actions.qr.modal_submit'));
        $this->modalContent(static fn (BioPage $record): View => self::renderPreviewView($record));

        $this->schema([
            Select::make('format')
                ->label(BiopageLabels::text('actions.qr.format_label'))
                ->options([
                    'svg' => BiopageLabels::text('actions.qr.format_svg'),
                    'png' => BiopageLabels::text('actions.qr.format_png'),
                ])
                ->default('svg')
                ->required(),
        ]);

        $this->action(static fn (array $data, BioPage $record): ?StreamedResponse => self::handleDownload($data, $record));
    }

    public static function getDefaultName(): string
    {
        return 'buildBioPageQrCode';
    }

    private static function renderPreviewView(BioPage $record): View
    {
        $qrUrl = BioPageQrUrlBuilder::buildQrUrl($record);
        $previewSize = PluginConfig::positiveInt('filament-biopage.qr.preview_size', 240);
        $margin = PluginConfig::positiveInt('filament-biopage.qr.margin', 2);

        return ViewFacade::first(['filament-biopage::actions.build-qr-code-preview'], [
            'qrUrl' => $qrUrl,
            'svg' => BioPageQrUrlBuilder::renderSvgPreview($record, $previewSize, $margin),
        ]);
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function handleDownload(array $data, BioPage $record): ?StreamedResponse
    {
        $rawFormat = $data['format'] ?? 'svg';
        $format = $rawFormat === 'png' ? 'png' : 'svg';

        if ($format === 'png' && ! BioPageQrUrlBuilder::supportsPng()) {
            Notification::make()
                ->title(BiopageLabels::text('actions.qr.missing_png_title'))
                ->body(BiopageLabels::text('actions.qr.missing_png_body'))
                ->warning()
                ->send();

            return null;
        }

        $size = PluginConfig::positiveInt(
            $format === 'png' ? 'filament-biopage.qr.download_size' : 'filament-biopage.qr.preview_size',
            $format === 'png' ? 1024 : 240,
        );
        $margin = PluginConfig::positiveInt('filament-biopage.qr.margin', 2);

        $content = BioPageQrUrlBuilder::renderExport($record, $format, $size, $margin);
        $filename = BioPageQrUrlBuilder::buildFilename($record->handle, $format);
        $mime = $format === 'png' ? 'image/png' : 'image/svg+xml';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, ['Content-Type' => $mime]);
    }
}
