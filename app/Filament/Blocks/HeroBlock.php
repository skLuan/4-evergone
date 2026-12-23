<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Encabezado de página. Es el único bloque que renderiza el <h1>.
 *
 * Se arma con código (lo normal, como el bloque HTML) o con campos simples. Los heroes guardados
 * antes de tener `format` usan campos.
 */
class HeroBlock
{
    public const TYPE = 'hero';

    public const HTML = 'html';

    public const FIELDS = 'fields';

    /** @param  array<string, mixed>  $data */
    public static function usesHtml(array $data): bool
    {
        return ($data['format'] ?? self::FIELDS) === self::HTML;
    }

    public static function make(): Block
    {
        $usesHtml = fn (Get $get): bool => $get('format') === self::HTML;

        return Block::make(self::TYPE)
            ->label('Hero (H1)')
            ->icon('heroicon-o-sparkles')
            ->maxItems(1)
            ->schema([
                ToggleButtons::make('format')
                    ->label('Build it with')
                    ->options([self::HTML => 'HTML', self::FIELDS => 'Simple fields'])
                    ->default(self::HTML)
                    ->afterStateHydrated(fn (ToggleButtons $component, ?string $state) => $component->state($state ?? self::FIELDS))
                    ->grouped()
                    ->required(),
                // Se ocultan en el navegador: cambiar de modo no borra lo que se escribió en el otro.
                Group::make(BlockFields::code(required: $usesHtml))
                    ->visibleJs("\$get('format') === 'html'"),
                Group::make([
                    TextInput::make('eyebrow')->maxLength(120),
                    TextInput::make('heading')->label('Heading (H1)')->required(fn (Get $get): bool => ! $usesHtml($get))->maxLength(160),
                    Textarea::make('subheading')->rows(3)->maxLength(500),
                    Grid::make(2)->schema([
                        TextInput::make('cta_label')->label('Primary button label'),
                        BlockFields::url('cta_url')->label('Primary button URL')->placeholder('/contact'),
                        TextInput::make('secondary_cta_label')->label('Secondary button label'),
                        BlockFields::url('secondary_cta_url')->label('Secondary button URL')->placeholder('tel:+19545147295'),
                    ]),
                    BlockFields::image()->helperText('Optional. Shown next to the heading on desktop and loaded first (it is usually the largest element on screen).'),
                ])->visibleJs("\$get('format') !== 'html'"),
            ]);
    }
}
