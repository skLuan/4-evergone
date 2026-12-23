<?php

namespace App\Filament\Resources\Pages\Pages;

use Illuminate\Contracts\View\View;

/** Crear y editar muestran el título y las acciones en la barra de PageEditor (ADR-0021). */
trait HasEditorBar
{
    public function getHeader(): ?View
    {
        return view('filament.page-breadcrumbs', ['breadcrumbs' => $this->getBreadcrumbs()]);
    }

    /** Guardar está en la barra. */
    protected function getFormActions(): array
    {
        return [];
    }
}
