<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/** Encabezado de página. Es el único bloque que renderiza el <h1>. */
class HeroBlock
{
    public const TYPE = 'hero';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Hero (H1)')
            ->icon('heroicon-o-sparkles')
            ->maxItems(1)
            ->schema([
                TextInput::make('eyebrow')->maxLength(120),
                TextInput::make('heading')->label('Heading (H1)')->required()->maxLength(160),
                Textarea::make('subheading')->rows(3)->maxLength(500),
                Grid::make(2)->schema([
                    TextInput::make('cta_label')->label('Primary button label'),
                    BlockFields::url('cta_url')->label('Primary button URL')->placeholder('/contact'),
                    TextInput::make('secondary_cta_label')->label('Secondary button label'),
                    BlockFields::url('secondary_cta_url')->label('Secondary button URL')->placeholder('tel:+19545147295'),
                ]),
                BlockFields::image()->helperText('Optional. Shown next to the heading on desktop and loaded first (it is usually the largest element on screen).'),
            ]);
    }
}
