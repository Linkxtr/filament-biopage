<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Linkxtr\FilamentBiopage\Resources\BioPageResource;

final class ListBioPages extends ListRecords
{
    protected static string $resource = BioPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
