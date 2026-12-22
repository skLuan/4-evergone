<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Caso de estudio con cronología (Regent Square: Day 1 → Month 18). */
class CaseStudyBlock
{
    public const TYPE = 'case_study';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Case study (timeline)')
            ->icon('heroicon-o-clipboard-document-check')
            ->schema([
                ...BlockFields::heading(),
                TextInput::make('property')->label('Property / client')->maxLength(120)->placeholder('Regent Square HOA, West Palm Beach'),
                BlockFields::image(),
                Repeater::make('milestones')
                    ->schema([
                        TextInput::make('label')->required()->maxLength(30)->placeholder('Month 6'),
                        TextInput::make('title')->required()->maxLength(120),
                        Textarea::make('body')->rows(2)->maxLength(400),
                    ])
                    ->itemLabel(fn (array $state): ?string => trim(($state['label'] ?? '').' · '.($state['title'] ?? ''), ' ·') ?: null)
                    ->collapsible()
                    ->minItems(2)
                    ->maxItems(6)
                    ->defaultItems(3),
                BlockFields::background(),
            ]);
    }
}
