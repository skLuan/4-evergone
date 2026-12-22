<?php

namespace App\Filament\Resources\Media\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        FileUpload::make('path')
                            ->label('Image')
                            ->image()
                            ->disk('public')
                            ->visibility('public')
                            ->directory(fn (): string => 'media/'.now()->format('Y/m'))
                            // SVG no: puede llevar scripts (ADR-0012).
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(8192)
                            ->storeFileNamesIn('filename')
                            ->imageEditor()
                            // Reemplazar el archivo cambia páginas ya publicadas: solo admin (MediaPolicy).
                            ->disabled(fn (string $operation): bool => self::isFileLocked($operation))
                            ->required(fn (string $operation): bool => ! self::isFileLocked($operation))
                            ->helperText('JPG, PNG or WebP up to 8 MB. Upload the largest version you have: smaller WebP copies are made automatically.'),
                        TextInput::make('alt')
                            ->label('Alt text')
                            ->required()
                            ->maxLength(200)
                            ->helperText('Describe what the image shows for people who can’t see it, e.g. "Freshly edged turf at a community entrance".'),
                        Textarea::make('caption')
                            ->rows(2)
                            ->maxLength(255),
                    ]),
            ]);
    }

    private static function isFileLocked(string $operation): bool
    {
        return $operation === 'edit' && ! auth()->user()->isAdmin();
    }
}
