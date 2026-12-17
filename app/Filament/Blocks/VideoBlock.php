<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;

/** Video de YouTube o Vimeo (embed sin cookies de YouTube). */
class VideoBlock
{
    public const TYPE = 'video';

    public static function make(): Block
    {
        return Block::make(self::TYPE)
            ->label('Video')
            ->icon('heroicon-o-play-circle')
            ->schema([
                ...BlockFields::heading(required: false),
                TextInput::make('url')
                    ->label('YouTube or Vimeo URL')
                    ->required()
                    ->url()
                    ->regex('/^https:\/\/(www\.)?(youtube\.com|youtu\.be|vimeo\.com)\//')
                    ->placeholder('https://www.youtube.com/watch?v=…'),
                TextInput::make('title')
                    ->label('Video title (for screen readers)')
                    ->required()
                    ->maxLength(120),
                BlockFields::background(),
            ]);
    }

    /** Convierte la URL pública en la URL de embed, o null si no es de un proveedor permitido. */
    public static function embedUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', $url, $match)) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $match)) {
            return 'https://player.vimeo.com/video/'.$match[1].'?dnt=1';
        }

        return null;
    }
}
