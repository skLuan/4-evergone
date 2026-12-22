<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/** Grilla de tarjetas: servicios, "Who we serve", contenido de reportes. */
class FeatureGridBlock
{
    public const TYPE = 'feature_grid';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Feature grid (cards)')
            ->icon('heroicon-o-squares-2x2')
            ->schema([
                ...BlockFields::heading(),
                Repeater::make('items')
                    ->label('Cards')
                    ->schema([
                        TextInput::make('title')->required()->maxLength(100),
                        Textarea::make('body')->rows(2)->maxLength(400),
                        TagsInput::make('bullets')->placeholder('Add a bullet and press Enter'),
                        Grid::make(2)->schema([
                            TextInput::make('link_label')->maxLength(60),
                            BlockFields::url('link_url')->placeholder('/lawn-service'),
                        ]),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->collapsible()
                    ->minItems(1)
                    ->maxItems(12)
                    ->defaultItems(3),
                Grid::make(2)->schema([
                    Select::make('columns')->options([2 => '2', 3 => '3', 4 => '4'])->default(3)->selectablePlaceholder(false),
                    BlockFields::background(),
                ]),
            ]);
    }
}
