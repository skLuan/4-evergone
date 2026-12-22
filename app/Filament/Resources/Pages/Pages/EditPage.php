<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Guardar nunca cambia el sitio público; publicar es una acción aparte, solo de admin (ADR-0014).
 *
 * @method Page getRecord()
 */
class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return match (true) {
            ! $this->getRecord()->isPublished() => 'Draft. Visitors can’t see this page.',
            $this->getRecord()->hasUnpublishedChanges() => 'Published, with changes that visitors can’t see yet.',
            default => 'Published. Visitors see this version.',
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->color('gray')
                ->icon('heroicon-o-eye')
                ->tooltip('Opens the last saved draft')
                ->url(fn (Page $record): string => route('pages.preview.open', $record))
                ->openUrlInNewTab(),

            Action::make('publish')
                ->label(fn (Page $record): string => $record->isPublished() ? 'Publish changes' : 'Publish')
                ->icon('heroicon-o-rocket-launch')
                ->authorize('publish')
                // Guarda antes de publicar: valida el formulario y no deja fuera lo último que se escribió.
                ->action(function (Page $record): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $record->publish();

                    $this->reload('Page published');
                }),

            ActionGroup::make([
                Action::make('discard')
                    ->label('Discard changes')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (Page $record): bool => $record->hasUnpublishedChanges())
                    ->requiresConfirmation()
                    ->modalDescription('The editor goes back to the published version. The discarded draft stays in History.')
                    ->action(function (Page $record): void {
                        $record->discardChanges();

                        $this->reload('Changes discarded');
                    }),
                Action::make('unpublish')
                    ->icon('heroicon-o-eye-slash')
                    ->authorize('publish')
                    ->visible(fn (Page $record): bool => $record->isPublished())
                    ->requiresConfirmation()
                    ->modalDescription('Visitors will get a "not found" error at this address until you publish it again.')
                    ->action(function (Page $record): void {
                        $record->unpublish();

                        $this->reload('Page unpublished');
                    }),
                DeleteAction::make(),
            ]),
        ];
    }

    /** Edita lo más reciente: el borrador pendiente si lo hay. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->getRecord()->workingContent();
    }

    /** @param Page $record */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->saveContent($data);

        return $record;
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Save draft');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Draft saved')
            ->body($this->getRecord()->hasUnpublishedChanges() ? 'The published page has not changed.' : null);
    }

    /** Recarga la página para que el formulario, el estado y el historial muestren lo mismo. */
    private function reload(string $message): void
    {
        Notification::make()->success()->title($message)->send();

        $this->redirect(PageResource::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
