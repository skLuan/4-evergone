<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/** Testimonios de clientes. Solo testimonios reales, con permiso del cliente. */
class TestimonialsBlock
{
    public const TYPE = 'testimonials';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Testimonials')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->schema([
                ...BlockFields::heading(required: false),
                Repeater::make('items')
                    ->label('Testimonials')
                    ->schema([
                        Textarea::make('quote')->required()->rows(3)->maxLength(600),
                        Grid::make(2)->schema([
                            TextInput::make('name')->required()->maxLength(80),
                            TextInput::make('role')->maxLength(120)->placeholder('Board President, Sunrise HOA'),
                        ]),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                    ->collapsible()
                    ->minItems(1)
                    ->maxItems(6)
                    ->defaultItems(2),
                BlockFields::background(),
            ]);
    }
}
