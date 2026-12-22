<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/** Franja de llamada a la acción con botón y teléfono oficial. */
class CtaBlock
{
    public const TYPE = 'cta';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Call to action')
            ->icon('heroicon-o-megaphone')
            ->schema([
                TextInput::make('heading')->required(),
                Textarea::make('body')->rows(2),
                TextInput::make('button_label')->default('Request a Property Assessment'),
                BlockFields::url('button_url')->default('/contact'),
                Toggle::make('show_phone')->label('Show phone button')->default(true),
            ]);
    }
}
