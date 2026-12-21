<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas;

use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Linkxtr\Biopage\Enums\BioPageStatus;
use Linkxtr\Biopage\Enums\ThemeMode;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\Biopage\Services\HandleValidator;
use Linkxtr\Biopage\Services\ThemeValidator;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;
use Linkxtr\Links\Models\LinkCampaign;
use Linkxtr\Links\Models\LinkPixel;

final class BioPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            self::profileSection(),
            self::themeSection(),
            self::seoSection(),
            self::blocksSection(),
        ]);
    }

    private static function profileSection(): Section
    {
        return Section::make(BiopageLabels::text('sections.profile'))
            ->columns(2)
            ->schema([
                TextInput::make('handle')
                    ->label(BiopageLabels::text('fields.handle'))
                    ->required()
                    ->maxLength(64)
                    ->live(onBlur: true)
                    ->dehydrateStateUsing(static fn (?string $state): string => app(HandleValidator::class)->normalize($state ?? ''))
                    ->unique(BioPage::class, 'handle', ignoreRecord: true)
                    ->helperText(static fn (Get $get): string => BiopageLabels::text('fields.handle_helper', [
                        'url' => BioPageValidationRules::previewHandleUrl($get('handle')),
                    ]))
                    ->rule(static fn (): Closure => BioPageValidationRules::handleRule()),
                TextInput::make('display_name')
                    ->label(BiopageLabels::text('fields.display_name'))
                    ->required()
                    ->maxLength(150),
                Select::make('status')
                    ->label(BiopageLabels::text('fields.status'))
                    ->options(self::statusOptions())
                    ->default(BioPageStatus::Published->value)
                    ->required(),
                Select::make('campaign_id')
                    ->label(BiopageLabels::text('fields.campaign'))
                    ->relationship(
                        'campaign',
                        'name',
                        modifyQueryUsing: static fn (Builder $query): Builder => LinkCampaign::applyTenantFilter(
                            $query,
                            PanelTenantResolver::resolveTenantId(),
                        ),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->visible(static fn (): bool => FilamentBiopagePlugin::find()?->isCampaignsEnabled() ?? true),
                TextInput::make('avatar_url')
                    ->label(BiopageLabels::text('fields.avatar_url'))
                    ->maxLength(2048)
                    ->rule(static fn (): Closure => BioPageValidationRules::avatarUrlRule()),
                Select::make('pixels')
                    ->label(BiopageLabels::text('fields.pixels'))
                    ->relationship(
                        'pixels',
                        'name',
                        modifyQueryUsing: static fn (Builder $query): Builder => LinkPixel::applyTenantFilter(
                            $query,
                            PanelTenantResolver::resolveTenantId(),
                        ),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->visible(static fn (): bool => FilamentBiopagePlugin::find()?->isPixelsEnabled() ?? true)
                    ->saveRelationshipsUsing(static function (BioPage $record, mixed $state): void {
                        $ids = [];
                        if (is_array($state)) {
                            foreach ($state as $rawId) {
                                $id = filter_var($rawId, FILTER_VALIDATE_INT);
                                if (is_int($id)) {
                                    $ids[] = $id;
                                }
                            }
                        }
                        BioPages::syncPixels($record, $ids);
                    }),
                Textarea::make('bio')
                    ->label(BiopageLabels::text('fields.bio'))
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    private static function themeSection(): Section
    {
        $defaults = app(ThemeValidator::class)->resolveDefaults();

        return Section::make(BiopageLabels::text('sections.theme'))
            ->columns(2)
            ->schema([
                ColorPicker::make('theme.primary_color')
                    ->label(BiopageLabels::text('fields.primary_color'))
                    ->hex()
                    ->default($defaults['primary_color'])
                    ->required()
                    ->rule(static fn (): Closure => BioPageValidationRules::hexColorRule()),
                Select::make('theme.mode')
                    ->label(BiopageLabels::text('fields.theme_mode'))
                    ->options(self::themeModeOptions())
                    ->default($defaults['mode'])
                    ->required(),
            ]);
    }

    private static function seoSection(): Section
    {
        return Section::make(BiopageLabels::text('sections.seo'))
            ->collapsed()
            ->columns(1)
            ->schema([
                TextInput::make('seo_title')
                    ->label(BiopageLabels::text('fields.seo_title'))
                    ->maxLength(160),
                Textarea::make('seo_description')
                    ->label(BiopageLabels::text('fields.seo_description'))
                    ->rows(2)
                    ->maxLength(320),
            ]);
    }

    private static function blocksSection(): Section
    {
        return Section::make(BiopageLabels::text('sections.blocks'))
            ->schema([
                BioBlockRepeater::make(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(): array
    {
        $options = [];
        foreach (BioPageStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function themeModeOptions(): array
    {
        $options = [];
        foreach (ThemeMode::cases() as $mode) {
            $options[$mode->value] = $mode->label();
        }

        return $options;
    }
}
