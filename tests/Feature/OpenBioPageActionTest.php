<?php

declare(strict_types=1);

use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Actions\OpenBioPageAction;

covers(OpenBioPageAction::class);

it('configures OpenBioPageAction to open canonical BioPages::publicUrl in a new tab', function (): void {
    $page = BioPage::factory()->create(['handle' => 'khaled']);
    $action = OpenBioPageAction::make()->record($page);

    expect(OpenBioPageAction::getDefaultName())->toBe('openBioPage')
        ->and($action->getView())->toBe('filament::components.button.index')
        ->and($action->getLabel())->toBe('Open Page')
        ->and($action->getIcon())->toBe('heroicon-o-arrow-top-right-on-square')
        ->and($action->getColor())->toBe('gray')
        ->and($action->getUrl())->toBe(BioPages::publicUrl($page))
        ->and($action->shouldOpenUrlInNewTab())->toBeTrue();
});
