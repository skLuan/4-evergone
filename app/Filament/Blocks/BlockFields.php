<?php

namespace App\Filament\Blocks;

use App\Filament\Components\SectionCodeEditor;
use App\Models\Media;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/** Campos que repiten varios bloques: encabezado de sección, fondo e imagen. */
class BlockFields
{
    public const BACKGROUNDS = [
        'default' => 'White',
        'muted' => 'Soft green',
        'brand' => 'Brand green',
    ];

    /** Eyebrow + título (h2) + intro. @return list<\Filament\Forms\Components\Field> */
    public static function heading(bool $required = true): array
    {
        return [
            TextInput::make('eyebrow')->maxLength(80)->helperText('Optional short line above the heading. Use only if it adds information.'),
            TextInput::make('heading')->label('Heading (H2)')->required($required)->maxLength(160),
            Textarea::make('intro')->rows(2)->maxLength(400),
        ];
    }

    public static function background(): Select
    {
        return Select::make('background')
            ->options(self::BACKGROUNDS)
            ->default('default')
            ->selectablePlaceholder(false);
    }

    public static function image(string $name = 'media_id', string $label = 'Image'): Select
    {
        return Select::make($name)
            ->label($label)
            ->options(fn (): array => Media::pickerOptions())
            ->searchable()
            ->helperText('Upload images first in the Media library.');
    }

    /** Destino de un botón o enlace. Rechaza esquemas que ejecutan código, como `javascript:`. */
    public static function url(string $name): TextInput
    {
        return TextInput::make($name)
            ->maxLength(500)
            ->regex('~^(/(?!/)|#|https?://|mailto:|tel:)\S*$~i')
            ->validationMessages(['regex' => 'Use a page path like /contact, a full https:// address, or a mailto: or tel: link.']);
    }

    /** Código de una sección y su apagado (ADR-0015). @return list<\Filament\Forms\Components\Field> */
    public static function code(bool|Closure $required = true): array
    {
        return [
            SectionCodeEditor::make('html')
                ->label('Code')
                ->required($required)
                ->rule('max:300000')
                ->helperText('Paste everything together: <style>, HTML and <script>. Use the fe-* classes from the designers brief first. The CSS only affects this section; write "selector" for the section itself. In the script, "section" is the section element.'),
            Toggle::make('js_off')
                ->label('Turn off this section’s script')
                ->helperText('The content stays visible. Use it if the script causes problems.'),
        ];
    }

    /** Clases de la <section> según el fondo elegido. */
    public static function sectionClass(array $data, string $extra = ''): string
    {
        return trim('fe-section '.match ($data['background'] ?? 'default') {
            'muted' => 'fe-section--muted',
            'brand' => 'fe-section--brand',
            default => '',
        }.' '.$extra);
    }
}
