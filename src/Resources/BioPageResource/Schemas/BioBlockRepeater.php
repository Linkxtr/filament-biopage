<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas;

use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Enums\SocialPlatform;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

final class BioBlockRepeater
{
    public static function make(): Repeater
    {
        return Repeater::make('blocks')
            ->label(BiopageLabels::text('fields.blocks'))
            ->reorderable()
            ->collapsible()
            ->columns(2)
            ->itemLabel(static fn (array $state): string => self::formatItemLabel($state))
            ->schema([
                Hidden::make('id'),
                ...self::coreFields(),
                ...self::payloadFields(),
                ...self::scheduleFields(),
            ]);
    }

    /**
     * @return list<Component>
     */
    private static function coreFields(): array
    {
        return [
            Select::make('type')
                ->label(BiopageLabels::text('fields.block_type'))
                ->options(self::blockTypeOptions())
                ->default(BlockType::Link->value)
                ->live()
                ->required(),
            TextInput::make('label')
                ->label(BiopageLabels::text('fields.block_label'))
                ->maxLength(255)
                ->visible(static fn (Get $get): bool => $get('type') !== BlockType::Divider->value)
                ->required(static fn (Get $get): bool => in_array($get('type'), [BlockType::Link->value, BlockType::Heading->value], true)),
            TextInput::make('url')
                ->label(BiopageLabels::text('fields.block_url'))
                ->columnSpanFull()
                ->visible(static fn (Get $get): bool => in_array($get('type'), [BlockType::Link->value, BlockType::Social->value], true))
                ->required(static fn (Get $get): bool => in_array($get('type'), [BlockType::Link->value, BlockType::Social->value], true))
                ->rule(static fn (Get $get): Closure => BioPageValidationRules::blockUrlRule($get('type'))),
            TextInput::make('payload.subtitle')
                ->label(BiopageLabels::text('fields.block_subtitle'))
                ->columnSpanFull()
                ->visible(static fn (Get $get): bool => in_array($get('type'), [BlockType::Link->value, BlockType::Heading->value], true)),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function payloadFields(): array
    {
        return [
            Select::make('payload.platform')
                ->label(BiopageLabels::text('fields.block_platform'))
                ->options(self::socialPlatformOptions())
                ->visible(static fn (Get $get): bool => $get('type') === BlockType::Social->value)
                ->required(static fn (Get $get): bool => $get('type') === BlockType::Social->value),
            Textarea::make('payload.body')
                ->label(BiopageLabels::text('fields.block_body'))
                ->rows(3)
                ->columnSpanFull()
                ->visible(static fn (Get $get): bool => $get('type') === BlockType::Text->value)
                ->required(static fn (Get $get): bool => $get('type') === BlockType::Text->value),
            ...self::contactFields(),
            TextInput::make('payload.caption')
                ->label(BiopageLabels::text('fields.block_qr_caption'))
                ->visible(static fn (Get $get): bool => $get('type') === BlockType::QrCard->value),
            TextInput::make('payload.size')
                ->label(BiopageLabels::text('fields.block_qr_size'))
                ->numeric()
                ->minValue(120)
                ->maxValue(1024)
                ->visible(static fn (Get $get): bool => $get('type') === BlockType::QrCard->value),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function contactFields(): array
    {
        $isContact = static fn (Get $get): bool => $get('type') === BlockType::Contact->value;

        return [
            TextInput::make('payload.email')
                ->label(BiopageLabels::text('fields.block_contact_email'))
                ->email()
                ->visible($isContact)
                ->required(static fn (Get $get): bool => self::isContactWithoutAnyField($get)),
            TextInput::make('payload.phone')
                ->label(BiopageLabels::text('fields.block_contact_phone'))
                ->visible($isContact),
            TextInput::make('payload.whatsapp')
                ->label(BiopageLabels::text('fields.block_contact_whatsapp'))
                ->visible($isContact),
            TextInput::make('payload.website')
                ->label(BiopageLabels::text('fields.block_contact_website'))
                ->url()
                ->visible($isContact),
            TextInput::make('payload.location')
                ->label(BiopageLabels::text('fields.block_contact_location'))
                ->maxLength(255)
                ->visible($isContact),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function scheduleFields(): array
    {
        return [
            Toggle::make('is_active')
                ->label(BiopageLabels::text('fields.block_is_active'))
                ->default(true)
                ->columnSpanFull(),
            DateTimePicker::make('starts_at')
                ->label(BiopageLabels::text('fields.block_starts_at')),
            DateTimePicker::make('ends_at')
                ->label(BiopageLabels::text('fields.block_ends_at'))
                ->afterOrEqual('starts_at'),
        ];
    }

    private static function isContactWithoutAnyField(Get $get): bool
    {
        return $get('type') === BlockType::Contact->value
            && blank($get('payload.phone'))
            && blank($get('payload.whatsapp'))
            && blank($get('payload.website'))
            && blank($get('payload.location'));
    }

    /**
     * @param  array<mixed>  $state
     */
    private static function formatItemLabel(array $state): string
    {
        $rawType = $state['type'] ?? BlockType::Link->value;
        $type = is_string($rawType) ? BlockType::tryFrom($rawType) : null;
        $prefix = $type?->label() ?? BlockType::Link->label();
        $label = $state['label'] ?? null;

        return is_string($label) && trim($label) !== ''
            ? "{$prefix}: ".trim($label)
            : $prefix;
    }

    /**
     * @return array<string, string>
     */
    private static function blockTypeOptions(): array
    {
        $options = [];
        foreach (BlockType::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function socialPlatformOptions(): array
    {
        $options = [];
        foreach (SocialPlatform::cases() as $platform) {
            $options[$platform->value] = $platform->label();
        }

        return $options;
    }
}
