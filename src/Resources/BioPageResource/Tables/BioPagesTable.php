<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Linkxtr\Biopage\Enums\BioPageStatus;
use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Actions\BuildBioPageQrCodeAction;
use Linkxtr\FilamentBiopage\Actions\OpenBioPageAction;
use Linkxtr\FilamentBiopage\FilamentBiopagePlugin;
use Linkxtr\FilamentBiopage\Qr\BioPageQrUrlBuilder;
use Linkxtr\FilamentBiopage\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentBiopage\Translation\BiopageLabels;
use Linkxtr\FilamentQrCode\Tables\Columns\QrCodeColumn;
use Linkxtr\Links\Models\LinkCampaign;

final class BioPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('status')
                    ->options(self::statusFilterOptions()),
                SelectFilter::make('campaign')
                    ->relationship(
                        'campaign',
                        'name',
                        modifyQueryUsing: static fn (Builder $query): Builder => LinkCampaign::applyTenantFilter(
                            $query,
                            PanelTenantResolver::resolveTenantId(),
                        ),
                    )
                    ->visible(static fn (): bool => FilamentBiopagePlugin::find()?->isCampaignsEnabled() ?? true),
            ])
            ->recordActions(self::recordActions())
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    /**
     * @return list<Column>
     */
    private static function columns(): array
    {
        return [
            QrCodeColumn::make('qr')
                ->label(BiopageLabels::text('table.qr'))
                ->payload(static fn (BioPage $record): string => BioPageQrUrlBuilder::buildQrUrl($record))
                ->qrSize(44)
                ->qrMargin(1)
                ->previewable()
                ->downloadable()
                ->downloadFilename(static fn (BioPage $record): string => pathinfo(
                    BioPageQrUrlBuilder::buildFilename($record->handle, 'svg'),
                    PATHINFO_FILENAME,
                ))
                ->visible(static fn (): bool => FilamentBiopagePlugin::find()?->isQrCodeEnabled() ?? true),
            TextColumn::make('handle')
                ->label(BiopageLabels::text('table.handle'))
                ->state(static fn (BioPage $record): string => BioPages::publicUrl($record))
                ->copyable()
                ->copyMessage(BiopageLabels::text('table.handle_copied'))
                ->searchable()
                ->sortable(),
            TextColumn::make('display_name')
                ->label(BiopageLabels::text('table.display_name'))
                ->searchable()
                ->sortable(),
            TextColumn::make('campaign.name')
                ->label(BiopageLabels::text('table.campaign'))
                ->badge()
                ->placeholder(BiopageLabels::text('table.campaign_placeholder'))
                ->sortable()
                ->visible(static fn (): bool => FilamentBiopagePlugin::find()?->isCampaignsEnabled() ?? true),
            TextColumn::make('status')
                ->label(BiopageLabels::text('table.status'))
                ->badge()
                ->formatStateUsing(static fn (BioPageStatus $state): string => $state->label())
                ->color(static fn (BioPageStatus $state): string => match ($state) {
                    BioPageStatus::Published => 'success',
                    BioPageStatus::Draft => 'warning',
                    default => 'gray',
                })
                ->sortable(),
            TextColumn::make('blocks_count')
                ->label(BiopageLabels::text('table.blocks'))
                ->counts('blocks')
                ->numeric()
                ->sortable(),
            TextColumn::make('views_count')
                ->label(BiopageLabels::text('table.views'))
                ->numeric()
                ->sortable(),
        ];
    }

    /**
     * @return list<Action>
     */
    private static function recordActions(): array
    {
        return [
            BuildBioPageQrCodeAction::make()
                ->visible(static fn (): bool => FilamentBiopagePlugin::find()?->isQrCodeEnabled() ?? true),
            OpenBioPageAction::make(),
            Action::make('toggleStatus')
                ->label(static fn (BioPage $record): string => $record->status === BioPageStatus::Published
                    ? BiopageLabels::text('actions.draft')
                    : BiopageLabels::text('actions.publish'))
                ->icon(static fn (BioPage $record): string => $record->status === BioPageStatus::Published
                    ? 'heroicon-o-pause-circle'
                    : 'heroicon-o-play-circle')
                ->color(static fn (BioPage $record): string => $record->status === BioPageStatus::Published ? 'warning' : 'success')
                ->action(static function (BioPage $record): void {
                    if ($record->status === BioPageStatus::Published) {
                        BioPages::draft($record);
                        Notification::make()
                            ->title('Bio page moved to Draft')
                            ->success()
                            ->send();

                        return;
                    }

                    BioPages::publish($record);
                    Notification::make()
                        ->title('Bio page Published')
                        ->success()
                        ->send();
                }),
            EditAction::make(),
            DeleteAction::make()
                ->using(static fn (BioPage $record): bool => BioPages::delete($record)),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function statusFilterOptions(): array
    {
        $options = [];
        foreach (BioPageStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
