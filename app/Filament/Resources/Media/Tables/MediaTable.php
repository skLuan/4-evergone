<?php

namespace App\Filament\Resources\Media\Tables;

use App\Models\Media;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class MediaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('path')
                    ->label('')
                    ->disk('public')
                    ->imageHeight(56),
                TextColumn::make('alt')
                    ->label('Alt text')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Media $record): ?string => $record->filename),
                TextColumn::make('dimensions')
                    ->state(fn (Media $record): string => $record->width ? "{$record->width}×{$record->height}" : '—')
                    ->description(fn (Media $record): ?string => $record->size ? Number::fileSize($record->size) : null)
                    ->color('gray'),
                TextColumn::make('url')
                    ->label('URL for HTML blocks')
                    ->state(fn (Media $record): string => $record->src())
                    ->copyable()
                    ->copyMessage('URL copied')
                    ->fontFamily('mono')
                    ->size('sm')
                    ->color('gray'),
                TextColumn::make('created_at')->since()->sortable()->label('Uploaded'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (Media $record, DeleteAction $action): void {
                        $pages = $record->pagesUsing();

                        if ($pages->isEmpty()) {
                            return;
                        }

                        Notification::make()
                            ->danger()
                            ->title('This image is in use')
                            ->body('Remove it from these pages first: '.$pages->pluck('title')->implode(', ').'.')
                            ->send();

                        $action->cancel();
                    })
                    ->modalDescription('HTML blocks that paste this image’s URL can’t be checked automatically: they will show a broken image.'),
            ]);
    }
}
