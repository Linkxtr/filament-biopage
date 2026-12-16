<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Config\PluginConfig;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\CreateBioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\EditBioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Pages\ListBioPages;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas\BioPageForm;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Tables\BioPagesTable;
use Linkxtr\FilamentBiopage\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

/**
 * @extends resource<BioPage>
 */
final class BioPageResource extends Resource
{
    use ScopesToPluginTenant;

    protected static ?string $model = BioPage::class;

    public static function getNavigationIcon(): string|BackedEnum
    {
        $pluginIcon = FilamentBiopagePlugin::find()?->getNavigationIcon();

        if ($pluginIcon !== null) {
            return $pluginIcon;
        }

        $configured = config('filament-biopage.navigation.icon');

        return is_string($configured) && $configured !== ''
            ? $configured
            : 'heroicon-o-identification';
    }

    public static function getNavigationLabel(): string
    {
        return BiopageLabels::text('navigation.label');
    }

    public static function getModelLabel(): string
    {
        return BiopageLabels::text('navigation.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return BiopageLabels::text('navigation.plural_model_label');
    }

    public static function getNavigationSort(): int
    {
        $pluginSort = FilamentBiopagePlugin::find()?->getNavigationSort();

        if ($pluginSort !== null) {
            return $pluginSort;
        }

        return PluginConfig::positiveInt('filament-biopage.navigation.sort', 20);
    }

    public static function form(Schema $schema): Schema
    {
        return BioPageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BioPagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBioPages::route('/'),
            'create' => CreateBioPage::route('/create'),
            'edit' => EditBioPage::route('/{record}/edit'),
        ];
    }
}
