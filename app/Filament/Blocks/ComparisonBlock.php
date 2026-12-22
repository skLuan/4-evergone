<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/** Comparación de dos columnas ("A program repeats, a diagnosis responds"). La derecha es 4-Evergone. */
class ComparisonBlock
{
    public const TYPE = 'comparison';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Comparison (two columns)')
            ->icon('heroicon-o-scale')
            ->schema([
                ...BlockFields::heading(),
                Grid::make(2)->schema([
                    TextInput::make('left_title')->label('Left column title')->required()->placeholder('A typical program'),
                    TextInput::make('right_title')->label('Right column title (us)')->required()->placeholder('4-Evergone'),
                    TagsInput::make('left_items')->label('Left points')->required(),
                    TagsInput::make('right_items')->label('Right points')->required(),
                ]),
                BlockFields::background(),
            ]);
    }
}
