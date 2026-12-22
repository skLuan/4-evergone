<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageStatus;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')
                    ->formatStateUsing(fn (Page $record): string => $record->path())
                    ->searchable()
                    ->color('gray'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PageStatus $state): string => $state->label())
                    ->color(fn (PageStatus $state): string => $state === PageStatus::Published ? 'success' : 'gray'),
                TextColumn::make('changes')
                    ->state(fn (Page $record): ?string => $record->hasUnpublishedChanges() ? 'Unpublished changes' : null)
                    ->badge()
                    ->color('warning'),
                IconColumn::make('noindex')->boolean()->label('Noindex'),
                TextColumn::make('updated_at')->since()->sortable()->label('Updated'),
            ])
            ->filters([
                SelectFilter::make('status')->options(PageStatus::options()),
                Filter::make('changes')
                    ->label('With unpublished changes')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('draft')),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Page $record): string => url($record->path()))
                    ->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->isPublished()),
                Action::make('preview')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Page $record): string => route('pages.preview.open', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => ! $record->isPublished() || $record->hasUnpublishedChanges()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
