<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Actions;

use Filament\Actions\Action;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

final class OpenBioPageAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label(BiopageLabels::text('actions.open'));
        $this->icon('heroicon-o-arrow-top-right-on-square');
        $this->color('gray');
        $this->url(static fn (BioPage $record): string => BioPages::publicUrl($record));
        $this->openUrlInNewTab();
    }

    public static function getDefaultName(): string
    {
        return 'openBioPage';
    }
}
