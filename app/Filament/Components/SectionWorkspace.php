<?php

namespace App\Filament\Components;

use Filament\Schemas\Components\Component;

/**
 * Envuelve los campos de un bloque con los modos Edit / Split / Preview (ADR-0019).
 * BlockRegistry lo aplica a todos los bloques. JS: resources/js/admin/section-workspace.js.
 */
class SectionWorkspace extends Component
{
    protected string $view = 'filament.section-workspace';

    final public function __construct(protected string $blockType) {}

    public static function make(string $blockType): static
    {
        $static = app(static::class, ['blockType' => $blockType]);
        $static->configure();

        return $static;
    }

    public function getBlockType(): string
    {
        return $this->blockType;
    }
}
