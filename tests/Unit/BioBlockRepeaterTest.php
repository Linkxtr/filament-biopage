<?php

declare(strict_types=1);

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Enums\SocialPlatform;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\CreateBioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas\BioBlockRepeater;

covers(BioBlockRepeater::class);

it('configures repeater layout, item labels, and dynamic field visibility/validation for all 7 block types', function (): void {
    $schema = Schema::make(new CreateBioPage)->statePath('data')->components([BioBlockRepeater::make()]);
    /** @var Repeater $repeater */
    $repeater = $schema->getComponents()[0];

    expect($repeater)->toBeInstanceOf(Repeater::class)
        ->and($repeater->getLabel())->toBe('Blocks')
        ->and($repeater->isReorderable())->toBeTrue()
        ->and($repeater->isCollapsible())->toBeTrue()
        ->and($repeater->getColumns('lg'))->toBe(2);

    $repeater->state([
        'item-link' => ['type' => BlockType::Link->value, 'label' => '  Site  ', 'url' => 'https://example.com'],
        'item-social' => ['type' => BlockType::Social->value, 'label' => '   ', 'url' => 'https://x.com/linkxtr', 'payload' => ['platform' => 'x']],
        'item-contact-empty' => ['type' => BlockType::Contact->value, 'payload' => []],
        'item-contact-filled' => ['type' => BlockType::Contact->value, 'payload' => ['phone' => '+201000000000']],
        'item-heading' => ['type' => BlockType::Heading->value, 'label' => 'Top'],
        'item-text' => ['type' => BlockType::Text->value, 'payload' => ['body' => 'Hello']],
        'item-divider' => ['type' => BlockType::Divider->value],
        'item-qr' => ['type' => BlockType::QrCard->value, 'payload' => ['caption' => 'Scan', 'size' => 240]],
        'item-invalid' => ['type' => 123],
    ]);

    expect($repeater->getItemLabel('item-link'))->toBe('Link Button: Site')
        ->and($repeater->getItemLabel('item-social'))->toBe('Social Profile')
        ->and($repeater->getItemLabel('item-divider'))->toBe('Divider')
        ->and($repeater->getItemLabel('item-invalid'))->toBe('Link Button');

    $containers = $repeater->getChildSchemas();
    expect($containers)->toHaveCount(9);

    /** @var array<string, Component> $linkFields */
    $linkFields = [];
    foreach ($containers['item-link']->getComponents(withHidden: true) as $component) {
        /** @var Component $component */
        if (method_exists($component, 'getName')) {
            $linkFields[$component->getName()] = $component;
        }
    }

    expect($linkFields['id'])->toBeInstanceOf(Hidden::class)
        ->and($linkFields['type'])->toBeInstanceOf(Select::class)
        ->and($linkFields['type']->isLive())->toBeTrue()
        ->and($linkFields['type']->isRequired())->toBeTrue()
        ->and(count($linkFields['type']->getOptions()))->toBe(count(BlockType::cases()))
        ->and($linkFields['label'])->toBeInstanceOf(TextInput::class)
        ->and($linkFields['label']->getMaxLength())->toBe(255)
        ->and($linkFields['label']->isVisible())->toBeTrue()
        ->and($linkFields['label']->isRequired())->toBeTrue()
        ->and($linkFields['url'])->toBeInstanceOf(TextInput::class)
        ->and($linkFields['url']->getColumnSpan('default'))->toBe('full')
        ->and($linkFields['url']->isVisible())->toBeTrue()
        ->and($linkFields['url']->isRequired())->toBeTrue()
        ->and($linkFields['payload.subtitle'])->toBeInstanceOf(TextInput::class)
        ->and($linkFields['payload.subtitle']->getColumnSpan('default'))->toBe('full')
        ->and($linkFields['payload.subtitle']->isVisible())->toBeTrue()
        ->and($linkFields['payload.platform'])->toBeInstanceOf(Select::class)
        ->and(count($linkFields['payload.platform']->getOptions()))->toBe(count(SocialPlatform::cases()))
        ->and($linkFields['payload.platform']->isVisible())->toBeFalse()
        ->and($linkFields['payload.body'])->toBeInstanceOf(Textarea::class)
        ->and($linkFields['payload.body']->getRows())->toBe(3)
        ->and($linkFields['payload.body']->getColumnSpan('default'))->toBe('full')
        ->and($linkFields['payload.body']->isVisible())->toBeFalse()
        ->and($linkFields['payload.email']->isVisible())->toBeFalse()
        ->and($linkFields['payload.email']->isRequired())->toBeFalse()
        ->and($linkFields['payload.size'])->toBeInstanceOf(TextInput::class)
        ->and($linkFields['payload.size']->isNumeric())->toBeTrue()
        ->and($linkFields['payload.size']->getMinValue())->toBe(120)
        ->and($linkFields['payload.size']->getMaxValue())->toBe(1024)
        ->and($linkFields['payload.size']->isVisible())->toBeFalse()
        ->and($linkFields['is_active'])->toBeInstanceOf(Toggle::class)
        ->and($linkFields['is_active']->getDefaultState())->toBeTrue()
        ->and($linkFields['is_active']->getColumnSpan('default'))->toBe('full')
        ->and($linkFields['starts_at'])->toBeInstanceOf(DateTimePicker::class)
        ->and($linkFields['ends_at'])->toBeInstanceOf(DateTimePicker::class);

    $getField = static function (string $itemKey, string $name) use ($containers): Component {
        foreach ($containers[$itemKey]->getComponents(withHidden: true) as $component) {
            if (method_exists($component, 'getName') && $component->getName() === $name) {
                return $component;
            }
        }
        throw new RuntimeException("Missing {$name} in {$itemKey}");
    };

    expect($getField('item-social', 'label')->isRequired())->toBeFalse()
        ->and($getField('item-social', 'url')->isVisible())->toBeTrue()
        ->and($getField('item-social', 'url')->isRequired())->toBeTrue()
        ->and($getField('item-social', 'payload.platform')->isVisible())->toBeTrue()
        ->and($getField('item-social', 'payload.platform')->isRequired())->toBeTrue()
        ->and($getField('item-heading', 'label')->isRequired())->toBeTrue()
        ->and($getField('item-heading', 'url')->isVisible())->toBeFalse()
        ->and($getField('item-heading', 'payload.subtitle')->isVisible())->toBeTrue()
        ->and($getField('item-text', 'payload.body')->isVisible())->toBeTrue()
        ->and($getField('item-text', 'payload.body')->isRequired())->toBeTrue()
        ->and($getField('item-divider', 'label')->isVisible())->toBeFalse()
        ->and($getField('item-contact-empty', 'payload.email')->isVisible())->toBeTrue()
        ->and($getField('item-contact-empty', 'payload.email')->isRequired())->toBeTrue()
        ->and($getField('item-contact-filled', 'payload.email')->isRequired())->toBeFalse()
        ->and($getField('item-contact-filled', 'payload.phone')->isVisible())->toBeTrue()
        ->and($getField('item-contact-filled', 'payload.whatsapp')->isVisible())->toBeTrue()
        ->and($getField('item-contact-filled', 'payload.website')->isVisible())->toBeTrue()
        ->and($getField('item-contact-filled', 'payload.location')->isVisible())->toBeTrue()
        ->and($getField('item-contact-filled', 'payload.location')->getMaxLength())->toBe(255)
        ->and($getField('item-qr', 'payload.caption')->isVisible())->toBeTrue()
        ->and($getField('item-qr', 'payload.size')->isVisible())->toBeTrue();

    expect($schema->getComponents())->toHaveCount(1);
});
