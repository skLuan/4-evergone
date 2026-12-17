<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Preguntas frecuentes. WP-05 genera el JSON-LD FAQPage a partir de este bloque. */
class FaqBlock
{
    public const TYPE = 'faq';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('FAQ')
            ->icon('heroicon-o-question-mark-circle')
            ->schema([
                ...BlockFields::heading(),
                Repeater::make('items')
                    ->label('Questions')
                    ->schema([
                        TextInput::make('question')->required()->maxLength(200),
                        Textarea::make('answer')->required()->rows(3)->maxLength(1200),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                    ->collapsible()
                    ->minItems(1)
                    ->defaultItems(3),
                BlockFields::background(),
            ]);
    }
}
