<?php

namespace App\Support;

use App\Filament\Blocks\HtmlBlock;

/**
 * JS nuevo o cambiado que un admin debe leer antes de publicar (ADR-0015).
 */
class ScriptReview
{
    /** Usos raros en una animación. Es una ayuda para leer, no una barrera: el código se puede ofuscar. */
    private const UNUSUAL = [
        'sends or loads data' => '~\b(?:fetch|XMLHttpRequest|sendBeacon|WebSocket|EventSource)\b|\bimport\s*\(~',
        'runs hidden code' => '~\beval\s*\(|\bnew\s+Function\b|\batob\s*\(|\bdocument\s*\.\s*write|createElement\s*\(\s*["\'`]script~i',
        'reads cookies or saved data' => '~\bcookie\b|\blocalStorage\b|\bsessionStorage\b|\bindexedDB\b~',
        'touches forms or typing' => '~\bFormData\b|["\'`](?:submit|input|keydown|keyup|keypress)["\'`]|\.value\b~',
        'mentions the admin panel' => '~/admin\b|\blivewire\b|csrf~i',
        'sends visitors elsewhere' => '~\blocation\s*(?:\.\s*(?:href|assign|replace)|=)|\bwindow\s*\.\s*open\b~',
    ];

    /**
     * @param  array<int|string, array{type: string, data?: array<string, mixed>}>|null  $blocks  lo que se va a publicar
     * @param  array<int|string, array{type: string, data?: array<string, mixed>}>|null  $published  lo que ya está en línea
     * @return list<array{label: string, js: string, unusual: list<string>}>
     */
    public static function pending(?array $blocks, ?array $published): array
    {
        $approved = array_column(self::scripts($published), 'js');

        return array_values(array_filter(
            self::scripts($blocks),
            fn (array $script): bool => ! in_array($script['js'], $approved, true),
        ));
    }

    /**
     * @param  array<int|string, array{type: string, data?: array<string, mixed>}>|null  $blocks
     * @return list<array{label: string, js: string, unusual: list<string>}>
     */
    private static function scripts(?array $blocks): array
    {
        $scripts = [];
        $position = 0;

        foreach ($blocks ?? [] as $block) {
            $position++;
            $data = $block['data'] ?? [];

            if (($block['type'] ?? null) !== HtmlBlock::TYPE || ($data['js_off'] ?? false)) {
                continue;
            }

            $js = SectionCode::parse($data['html'] ?? null)->js;

            if ($js !== '') {
                $scripts[] = [
                    'label' => filled($data['label'] ?? null) ? $data['label'] : "Section {$position}",
                    'js' => $js,
                    'unusual' => array_keys(array_filter(self::UNUSUAL, fn (string $pattern): bool => (bool) preg_match($pattern, $js))),
                ];
            }
        }

        return $scripts;
    }
}
