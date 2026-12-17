<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/** Pares de fotos antes/después (transformaciones de césped). */
class BeforeAfterBlock
{
    public const TYPE = 'before_after';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Before / after')
            ->icon('heroicon-o-arrows-right-left')
            ->schema([
                ...BlockFields::heading(),
                Repeater::make('items')
                    ->label('Pairs')
                    ->schema([
                        Grid::make(2)->schema([
                            BlockFields::image('before_media_id', 'Before')->required(),
                            BlockFields::image('after_media_id', 'After')->required(),
                        ]),
                        TextInput::make('caption')->maxLength(160)->placeholder('Common-area turf, 4 months apart'),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['caption'] ?? null)
                    ->collapsible()
                    ->minItems(1)
                    ->maxItems(6)
                    ->defaultItems(1),
                BlockFields::background(),
            ]);
    }
}
