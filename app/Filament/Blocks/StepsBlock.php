<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Proceso en pasos numerados ("How our pest control service works"). Solo para secuencias reales. */
class StepsBlock
{
    public const TYPE = 'steps';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Steps (numbered process)')
            ->icon('heroicon-o-queue-list')
            ->schema([
                ...BlockFields::heading(),
                Repeater::make('items')
                    ->label('Steps')
                    ->schema([
                        TextInput::make('title')->required()->maxLength(100),
                        Textarea::make('body')->rows(2)->maxLength(400),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->collapsible()
                    ->minItems(2)
                    ->maxItems(6)
                    ->defaultItems(3),
                BlockFields::background(),
            ]);
    }
}
