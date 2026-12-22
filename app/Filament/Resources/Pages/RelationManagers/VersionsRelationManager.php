<?php

namespace App\Filament\Resources\Pages\RelationManagers;

use App\Enums\PageVersionEvent;
use App\Filament\Resources\Pages\PageResource;
use App\Models\PageVersion;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Historial de una página: ver una versión anterior y restaurarla. */
class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    protected static ?string $title = 'History';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('M j, Y g:i A', 'America/New_York'),
                TextColumn::make('event')
                    ->badge()
                    ->formatStateUsing(fn (PageVersionEvent $state): string => $state->label())
                    ->color(fn (PageVersionEvent $state): string => $state === PageVersionEvent::Published ? 'success' : 'gray'),
                TextColumn::make('user.name')->label('By')->placeholder('System'),
                TextColumn::make('title')->state(fn (PageVersion $record): ?string => $record->meta['title'] ?? null),
            ])
            ->recordActions([
                Action::make('preview')
                    ->icon('heroicon-o-eye')
                    ->url(fn (PageVersion $record): string => route('pages.preview.open', ['page' => $record->page_id, 'version' => $record->getKey()]))
                    ->openUrlInNewTab(),
                Action::make('restore')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->authorize(fn (): bool => auth()->user()->can('update', $this->getOwnerRecord()))
                    ->requiresConfirmation()
                    ->modalHeading('Restore this version?')
                    ->modalDescription('It replaces the current draft. If the page is published, visitors see no change until it is published again.')
                    ->action(function (PageVersion $record): void {
                        $page = $this->getOwnerRecord();
                        $page->restoreVersion($record);

                        Notification::make()->success()->title('Version restored as a draft')->send();

                        $this->redirect(PageResource::getUrl('edit', ['record' => $page]));
                    }),
            ]);
    }
}
