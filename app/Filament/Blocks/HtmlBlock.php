<?php

namespace App\Filament\Blocks;

use App\Support\HtmlSanitizer;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\TextInput;

/**
 * HTML libre para diseñadores (ADR-0003). Reglas en docs/designers/brief.md.
 * Se sanea al guardar y otra vez al renderizar (ADR-0010).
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
                    ->dehydrateStateUsing(fn (?string $state): string => app(HtmlSanitizer::class)->sanitize($state))
                    ->helperText('Use only the fe-* classes from the designers brief. Scripts, styles, inline style="" and <h1> are removed when you save.'),
            ]);
    }
}
