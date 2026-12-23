<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;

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
                ...BlockFields::code(),
            ]);
    }
}
