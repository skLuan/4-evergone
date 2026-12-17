<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/** Cifras destacadas ("15+ years", "200+ properties", "4.7 Google"). */
class StatsBlock
{
    public const TYPE = 'stats';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Stats')
            ->icon('heroicon-o-chart-bar')
            ->schema([
                ...BlockFields::heading(required: false),
                Repeater::make('items')
                    ->schema([
                        TextInput::make('value')->required()->maxLength(12)->placeholder('15+'),
                        TextInput::make('label')->required()->maxLength(80)->placeholder('Years in Palm Beach County'),
                    ])
                    ->columns(2)
                    ->minItems(2)
                    ->maxItems(4)
                    ->defaultItems(3),
                BlockFields::background(),
            ]);
    }
}
