<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Components\PageEditor;
use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;

/** Toda página nace como borrador; se publica desde EditPage. */
class CreatePage extends CreateRecord
{
    use HasEditorBar;

    protected static string $resource = PageResource::class;

    /** Espacio para ver el código y el preview lado a lado (ADR-0019). */
    protected Width|string|null $maxContentWidth = Width::Full;

    public function getSubheading(): string
    {
        return 'New page. It starts as a draft.';
    }

    protected function getHeaderActions(): array
    {
        return [
            ...PageEditor::panelActions(),
            $this->getCreateFormAction()->label('Create draft'),
        ];
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft created';
    }
}
