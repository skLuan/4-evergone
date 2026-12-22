<?php

namespace App\Filament\Blocks;

use App\Filament\Components\SectionCodeEditor;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Sección libre para diseñadores: <style>, HTML y <script> en un solo texto (ADR-0015).
 * Reglas en docs/designers/brief.md. Se guarda como se pegó y se limpia al mostrarla
 * (App\Support\SectionCode): nada debe imprimir `data.html` directamente.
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
                SectionCodeEditor::make('html')
                    ->label('Code')
                    ->required()
                    ->rule('max:300000')
                    ->helperText('Paste everything together: <style>, HTML and <script>. Use the fe-* classes from the designers brief first. The CSS only affects this section; write "selector" for the section itself. In the script, "section" is the section element.'),
                Toggle::make('js_off')
                    ->label('Turn off this section’s script')
                    ->helperText('The content stays visible. Use it if the script causes problems.'),
            ]);
    }
}
