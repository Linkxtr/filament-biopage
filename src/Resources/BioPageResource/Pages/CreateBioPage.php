<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Support\BioPageBlockSynchronizer;

final class CreateBioPage extends CreateRecord
{
    protected static string $resource = BioPageResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): BioPage
    {
        return BioPageBlockSynchronizer::createWithBlocks($data);
    }
}
