<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;

/** Texto largo editable sin HTML (páginas legales, About). */
class RichTextBlock
{
    public const TYPE = 'rich_text';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Rich text')
            ->icon('heroicon-o-document-text')
            ->schema([
                TextInput::make('heading')->label('Heading (H2, optional)'),
                RichEditor::make('body')
                    ->required()
                    ->toolbarButtons([
                        ['bold', 'italic', 'link'],
                        ['h2', 'h3'],
                        ['bulletList', 'orderedList', 'blockquote'],
                        ['undo', 'redo'],
                    ]),
            ]);
    }
}
