<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Components\PageEditor;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\ScriptReview;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

/**
 * Guardar nunca cambia el sitio público; publicar es una acción aparte, solo de admin (ADR-0014).
 *
 * @method Page getRecord()
 */
class EditPage extends EditRecord
{
    use HasEditorBar;

    protected static string $resource = PageResource::class;

    /** Espacio para ver el código y el preview lado a lado (ADR-0019). */
    protected Width|string|null $maxContentWidth = Width::Full;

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
            ...PageEditor::panelActions(),

            Action::make('preview')
                ->color('gray')
                ->icon('heroicon-o-eye')
                ->tooltip('Opens the last saved draft')
                ->url(fn (Page $record): string => route('pages.preview.open', $record))
                ->openUrlInNewTab(),

            $this->getSaveFormAction()->color('gray'),

            Action::make('publish')
                ->label(fn (Page $record): string => $record->isPublished() ? 'Publish changes' : 'Publish')
                ->icon('heroicon-o-rocket-launch')
                ->authorize('publish')
                // El JS corre en el dominio del sitio: un admin lo lee antes de publicarlo (ADR-0015).
                ->modalHidden(fn (): bool => $this->pendingScripts() === [])
                ->modalHeading('Review the scripts before publishing')
                ->modalDescription('This code is new or has changed, and it will run for every visitor. If you don’t recognize something, ask before publishing.')
                ->modalWidth(Width::ThreeExtraLarge)
                ->modalSubmitActionLabel('Publish')
                ->modalContent(fn (): View => view('filament.script-review', ['scripts' => $this->pendingScripts()]))
                ->schema(fn (): array => $this->pendingScripts() === [] ? [] : [
                    Checkbox::make('reviewed')->label('I reviewed these scripts')->accepted(),
                ])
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

    /**
     * Scripts del formulario, con lo que aún no se guarda, que no están ya en línea.
     *
     * @return list<array{label: string, js: string, unusual: list<string>}>
     */
    private function pendingScripts(): array
    {
        $page = $this->getRecord();

        return ScriptReview::pending($this->form->getRawState()['blocks'] ?? [], $page->isPublished() ? $page->blocks : []);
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
