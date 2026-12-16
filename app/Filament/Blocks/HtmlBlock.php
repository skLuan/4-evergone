<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\TextInput;

/**
 * HTML libre para diseñadores (ADR-0003). Reglas en docs/designers/brief.md.
 *
 * TODO(WP-03): sanear al guardar y al renderizar con App\Support\HtmlSanitizer.
 * Hasta entonces solo usuarios de confianza deben tener acceso al admin.
 */
class HtmlBlock
{
    public const TYPE = 'html';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label(fn (?array $state): string => 'HTML'.(filled($state['label'] ?? null) ? ' — '.$state['label'] : ''))
            ->icon('heroicon-o-code-bracket')
            ->schema([
                TextInput::make('label')
                    ->label('Internal label')
                    ->helperText('Only visible in the admin, e.g. "Who we serve".'),
                CodeEditor::make('html')
                    ->label('HTML')
                    ->language(Language::Html)
                    ->required()
                    ->helperText('Use only the fe-* classes from the designers brief. No <script>, <style> or <h1>.'),
            ]);
    }
}
