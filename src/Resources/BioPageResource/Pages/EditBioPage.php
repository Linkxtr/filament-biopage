<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Actions\BuildBioPageQrCodeAction;
use Linkxtr\FilamentBiopage\Actions\OpenBioPageAction;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Resources\BioPageResource;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Support\BioPageBlockSynchronizer;

final class EditBioPage extends EditRecord
{
    protected static string $resource = BioPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OpenBioPageAction::make(),
            BuildBioPageQrCodeAction::make()
                ->visible(static fn (): bool => FilamentBiopagePlugin::find()?->isQrCodeEnabled() ?? true),
            DeleteAction::make()
                ->using(static fn (BioPage $record): bool => BioPages::delete($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var BioPage $record */
        $record = $this->getRecord();

        return array_merge($data, BioPageBlockSynchronizer::toFormData($record));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): BioPage
    {
        /** @var BioPage $record */
        return BioPageBlockSynchronizer::updateWithBlocks($record, $data);
    }
}
