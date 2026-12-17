<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;

/** Ciudades atendidas. Solo Palm Beach County (AGENTS.md regla 4: nada de Broward). */
class ServiceAreaBlock
{
    public const TYPE = 'service_area';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Service area')
            ->icon('heroicon-o-map-pin')
            ->schema([
                ...BlockFields::heading(),
                TagsInput::make('cities')
                    ->required()
                    ->placeholder('Add a city and press Enter')
                    ->helperText('Palm Beach County only.'),
                TextInput::make('note')->maxLength(200)->placeholder('Not on the list? Call us: we may still cover your property.'),
                BlockFields::background(),
            ]);
    }
}
