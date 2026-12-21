<?php

declare(strict_types=1);

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Linkxtr\Biopage\Enums\BioPageStatus;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Enums\SocialPlatform;
use Linkxtr\Biopage\Enums\ThemeMode;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioBlock;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\CreateBioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\EditBioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas\BioPageForm;
use Linkxtr\FilamentBiopage\Tests\Fixtures\Models\User;
use Linkxtr\Links\Models\LinkCampaign;
use Linkxtr\Links\Models\LinkPixel;

use function Pest\Livewire\livewire;

covers(
    BioPageForm::class,
    CreateBioPage::class,
    EditBioPage::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $this->actingAs($user);
});

it('validates form fields and creates bio pages with all 7 block types and short-link sync', function (): void {
    $campaign = LinkCampaign::factory()->create(['name' => 'Spring 2026']);
    $pixel = LinkPixel::factory()->create(['name' => 'Meta Main']);

    $component = livewire(CreateBioPage::class)
        ->assertSee('/@your-handle')
        ->assertFormFieldExists('handle', fn (TextInput $field): bool => $field->isRequired()
            && $field->getMaxLength() === 64
            && $field->isLiveOnBlur())
        ->assertFormFieldExists('display_name', fn (TextInput $field): bool => $field->isRequired() && $field->getMaxLength() === 150)
        ->assertFormFieldExists('status', fn (Select $field): bool => $field->isRequired()
            && $field->getDefaultState() === BioPageStatus::Published->value
            && count($field->getOptions()) === count(BioPageStatus::cases()))
        ->assertFormFieldExists('campaign_id', fn (Select $field): bool => $field->isSearchable() && $field->isPreloaded())
        ->assertFormFieldExists('avatar_url', fn (TextInput $field): bool => $field->getMaxLength() === 2048)
        ->assertFormFieldExists('pixels', fn (Select $field): bool => $field->isMultiple() && $field->isSearchable() && $field->isPreloaded())
        ->assertFormFieldExists('bio', fn (Textarea $field): bool => $field->getRows() === 3 && $field->getColumnSpan('default') === 'full')
        ->assertFormFieldExists('seo_title', fn (TextInput $field): bool => $field->getMaxLength() === 160)
        ->assertFormFieldExists('seo_description', fn (Textarea $field): bool => $field->getRows() === 2 && $field->getMaxLength() === 320)
        ->assertFormFieldExists('theme.primary_color', fn (ColorPicker $field): bool => $field->getDefaultState() === '#ff5600')
        ->assertFormFieldExists('theme.mode', fn (Select $field): bool => $field->getDefaultState() === ThemeMode::System->value)
        ->assertFormFieldExists('blocks', fn (Repeater $field): bool => $field->isReorderable());

    $sections = array_values(array_filter(
        $component->instance()->form->getComponents(withHidden: true),
        static fn (object $item): bool => $item instanceof Section,
    ));
    expect($sections)->toHaveCount(4)
        ->and($sections[0]->getHeading())->toBe('Profile & Routing')
        ->and($sections[0]->getColumns('lg'))->toBe(2)
        ->and($sections[1]->getHeading())->toBe('Minimal Theme')
        ->and($sections[1]->getColumns('lg'))->toBe(2)
        ->and($sections[2]->getHeading())->toBe('SEO & Metadata')
        ->and($sections[2]->isCollapsed())->toBeTrue()
        ->and($sections[2]->getColumns('lg'))->toBe(1)
        ->and($sections[3]->getHeading())->toBe('Content Blocks');

    $dehydrated = ['data' => ['handle' => null]];
    $component->instance()->form->getFlatFields()['handle']->dehydrateState($dehydrated);
    expect($dehydrated['data']['handle'])->toBe('');

    $component
        ->fillForm([
            'handle' => 'admin',
            'display_name' => 'Reserved',
            'avatar_url' => 'javascript:alert(1)',
            'theme' => ['primary_color' => 'invalid-color', 'mode' => 'system'],
        ])
        ->call('create')
        ->assertHasFormErrors(['handle', 'avatar_url', 'theme.primary_color']);

    livewire(CreateBioPage::class)
        ->fillForm([
            'handle' => 'Creator.Hub',
            'display_name' => 'Creator Hub',
            'bio' => 'All my links in one place.',
            'avatar_url' => 'https://example.com/avatar.png',
            'status' => BioPageStatus::Published->value,
            'campaign_id' => $campaign->id,
            'pixels' => [$pixel->id],
            'seo_title' => 'Creator Hub SEO',
            'seo_description' => 'Official bio page.',
            'theme' => [
                'primary_color' => '#112233',
                'mode' => ThemeMode::Dark->value,
            ],
            'blocks' => [
                [
                    'type' => BlockType::Heading->value,
                    'label' => 'Highlights',
                    'payload' => ['subtitle' => 'Featured work'],
                    'is_active' => true,
                ],
                [
                    'type' => BlockType::Link->value,
                    'label' => 'Official Site',
                    'url' => 'https://example.com/site',
                    'payload' => ['subtitle' => 'Visit now'],
                    'is_active' => true,
                ],
                [
                    'type' => BlockType::Social->value,
                    'label' => '',
                    'url' => 'https://x.com/linkxtr',
                    'payload' => ['platform' => SocialPlatform::X->value],
                    'is_active' => true,
                ],
                [
                    'type' => BlockType::Contact->value,
                    'label' => 'Contact',
                    'payload' => ['email' => 'team@example.com', 'location' => 'Cairo'],
                    'is_active' => true,
                ],
                [
                    'type' => BlockType::Text->value,
                    'label' => 'Note',
                    'payload' => ['body' => 'Subscribe to the newsletter!'],
                    'is_active' => true,
                ],
                [
                    'type' => BlockType::Divider->value,
                    'is_active' => true,
                ],
                [
                    'type' => BlockType::QrCard->value,
                    'label' => 'Share Card',
                    'payload' => ['caption' => 'Scan to share', 'size' => 280],
                    'is_active' => true,
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var BioPage $page */
    $page = BioPage::query()->where('handle', 'creator.hub')->firstOrFail();

    expect($page->display_name)->toBe('Creator Hub')
        ->and($page->theme)->toBe(['primary_color' => '#112233', 'mode' => 'dark'])
        ->and($page->campaign_id)->toBe($campaign->id)
        ->and($page->pixels()->pluck('link_pixels.id')->all())->toBe([$pixel->id])
        ->and($page->blocks()->count())->toBe(7);

    /** @var BioBlock $linkBlock */
    $linkBlock = $page->blocks()->where('type', BlockType::Link->value)->firstOrFail();
    expect($linkBlock->link_id)->not->toBeNull()
        ->and($linkBlock->link?->destination_url)->toBe('https://example.com/site')
        ->and($linkBlock->link?->pixels()->pluck('link_pixels.id')->all())->toBe([$pixel->id]);

    livewire(CreateBioPage::class)
        ->fillForm([
            'handle' => 'creator.hub',
            'display_name' => 'Duplicate Handle',
        ])
        ->call('create')
        ->assertHasFormErrors(['handle' => 'unique']);
});

it('validates block-type-specific dynamic rules in BioBlockRepeater', function (): void {
    livewire(CreateBioPage::class)
        ->fillForm([
            'handle' => 'block-rules',
            'display_name' => 'Block Rules',
            'blocks' => [
                [
                    'type' => BlockType::Link->value,
                    'label' => 'Unsafe',
                    'url' => 'javascript:alert(1)',
                ],
                [
                    'type' => BlockType::Contact->value,
                    'label' => 'Empty Contact',
                    'payload' => ['email' => 'not-an-email'],
                ],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors([
            'blocks.0.url',
            'blocks.1.payload.email',
        ]);

    livewire(CreateBioPage::class)
        ->fillForm([
            'handle' => 'empty-contact-rule',
            'display_name' => 'Empty Contact Rule',
            'blocks' => [
                [
                    'type' => BlockType::Contact->value,
                    'label' => 'Empty Contact',
                    'payload' => [],
                ],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['blocks.0.payload.email']);
});

it('edits bio page, hydrates blocks, syncs pixels and blocks, and exposes header actions on EditBioPage', function (): void {
    $pixelA = LinkPixel::factory()->create(['name' => 'Pixel A']);
    $pixelB = LinkPixel::factory()->create(['name' => 'Pixel B']);

    $page = BioPages::create([
        'handle' => 'editable',
        'display_name' => 'Original Name',
        'theme' => ['primary_color' => '#ff5600', 'mode' => 'light'],
    ], [$pixelA->id]);

    $block = BioPages::addBlock($page, [
        'type' => BlockType::Link->value,
        'label' => 'Old Link',
        'url' => 'https://example.com/old',
    ]);

    $edit = livewire(EditBioPage::class, ['record' => $page->getRouteKey()])
        ->assertSuccessful()
        ->assertActionExists('openBioPage')
        ->assertActionExists('buildBioPageQrCode')
        ->assertActionExists('delete')
        ->assertFormSet([
            'handle' => 'editable',
            'display_name' => 'Original Name',
            'theme' => ['primary_color' => '#ff5600', 'mode' => 'light'],
        ]);

    /** @var array<string, array<string, mixed>> $hydratedBlocks */
    $hydratedBlocks = $edit->get('data.blocks');
    expect($hydratedBlocks)->toHaveCount(1);
    $firstBlock = array_values($hydratedBlocks)[0];
    expect($firstBlock['id'])->toBe($block->id)
        ->and($firstBlock['label'])->toBe('Old Link');

    $edit
        ->fillForm([
            'handle' => 'editable',
            'display_name' => 'Updated Name',
            'pixels' => [$pixelB->id],
            'blocks' => [
                [
                    'id' => $block->id,
                    'type' => BlockType::Link->value,
                    'label' => 'New Link',
                    'url' => 'https://example.com/new',
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();
    $block->refresh();

    expect($page->display_name)->toBe('Updated Name')
        ->and($page->pixels()->pluck('link_pixels.id')->all())->toBe([$pixelB->id])
        ->and($block->label)->toBe('New Link')
        ->and($block->link?->destination_url)->toBe('https://example.com/new')
        ->and($block->link?->pixels()->pluck('link_pixels.id')->all())->toBe([$pixelB->id]);
});

it('respects lazy qrCode, campaigns, and pixels toggles in BioPageForm and EditBioPage', function (): void {
    $qrEnabled = false;
    $campaignsEnabled = false;
    $pixelsEnabled = false;

    $plugin = FilamentBiopagePlugin::get();
    $plugin
        ->qrCode(static function () use (&$qrEnabled): bool {
            return $qrEnabled;
        })
        ->campaigns(static function () use (&$campaignsEnabled): bool {
            return $campaignsEnabled;
        })
        ->pixels(static function () use (&$pixelsEnabled): bool {
            return $pixelsEnabled;
        });

    try {
        $pixel = LinkPixel::factory()->create(['name' => 'Keep Me']);
        $page = BioPages::create([
            'handle' => 'toggled-page',
            'display_name' => 'Toggled Page',
        ], [$pixel->id]);

        livewire(CreateBioPage::class)
            ->assertFormFieldHidden('campaign_id')
            ->assertFormFieldHidden('pixels');

        livewire(EditBioPage::class, ['record' => $page->getRouteKey()])
            ->assertFormFieldHidden('campaign_id')
            ->assertFormFieldHidden('pixels')
            ->assertActionHidden('buildBioPageQrCode')
            ->fillForm(['display_name' => 'Renamed Without Wiping Pixels'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($page->refresh()->display_name)->toBe('Renamed Without Wiping Pixels')
            ->and($page->pixels()->pluck('link_pixels.id')->all())->toBe([$pixel->id]);

        $qrEnabled = true;
        $campaignsEnabled = true;
        $pixelsEnabled = true;

        livewire(EditBioPage::class, ['record' => $page->getRouteKey()])
            ->assertFormFieldVisible('campaign_id')
            ->assertFormFieldVisible('pixels')
            ->assertActionVisible('buildBioPageQrCode');
    } finally {
        $plugin->qrCode()->campaigns()->pixels();
    }
});
