<?php

namespace App\Filament\Components;

use Filament\Forms\Components\Field;

/**
 * Editor de un solo texto con <style>, HTML y <script> (ADR-0015). No usa el CodeEditor de
 * Filament porque no permite atenuar partes. JS: resources/js/admin/section-code-editor.js.
 */
class SectionCodeEditor extends Field
{
    protected string $view = 'filament.section-code-editor';
}
