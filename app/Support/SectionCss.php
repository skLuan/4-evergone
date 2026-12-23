<?php

namespace App\Support;

/**
 * Limita el CSS de una sección a esa sección (ADR-0015): antepone su selector a cada regla.
 *
 * - `selector`, como en Elementor, es la sección. `:root`, `html` y `body` también.
 * - `.js` y `.no-js` viven en <html>, fuera de la sección: `.js .card` sigue funcionando.
 * - @keyframes, @font-face y compañía son globales por definición y se dejan como están.
 */
class SectionCss
{
    /** At-rules con reglas adentro: se procesan por dentro. */
    private const CONDITIONAL = ['media', 'supports', 'container', 'layer', 'starting-style'];

    private const GLOBAL = ['keyframes', '-webkit-keyframes', 'font-face', 'property', 'counter-style', 'font-feature-values'];

    /** @var list<string> */
    private array $warnings = [];

    private function __construct(private readonly string $scope) {}

    /** @return array{css: string, warnings: list<string>} */
    public static function scope(string $css, string $scope): array
    {
        $scoper = new self($scope);

        // Quita comentarios sin tocar los textos entre comillas.
        $css = preg_replace('~("(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\')|/\*.*?(?:\*/|$)~s', '$1', $css) ?? '';
        $css = $scoper->rules($scoper->withoutExternalUrls($css));

        // Dentro de <style>, "</" solo puede servir para cerrar la etiqueta.
        return ['css' => str_replace('</', '<\/', $css), 'warnings' => array_values(array_unique($scoper->warnings))];
    }

    private function rules(string $css): string
    {
        $output = [];

        foreach ($this->split($css) as [$prelude, $body]) {
            if (! str_starts_with($prelude, '@')) {
                // Sin bloque no es una regla (texto suelto o CSS incompleto).
                if ($body !== null && $prelude !== '') {
                    $output[] = $this->selectors($prelude).'{'.trim($body).'}';
                }

                continue;
            }

            $name = strtolower(preg_match('~^@([\w-]+)~', $prelude, $match) ? $match[1] : '');

            if ($body !== null && in_array($name, self::CONDITIONAL, true)) {
                $output[] = $prelude.'{'.$this->rules($body).'}';
            } elseif ($body !== null && in_array($name, self::GLOBAL, true)) {
                $output[] = $prelude.'{'.trim($body).'}';
            } else {
                $this->warnings[] = "@{$name} is not supported in a section and was ignored.";
            }
        }

        return implode("\n", $output);
    }

    /**
     * Corta el CSS en reglas del primer nivel: [texto antes de la llave, contenido o null].
     *
     * @return list<array{string, ?string}>
     */
    private function split(string $css): array
    {
        $rules = [];
        $prelude = '';
        $length = strlen($css);

        for ($i = 0; $i < $length; $i++) {
            $char = $css[$i];

            if ($char === '{') {
                $end = $this->blockEnd($css, $i);
                $rules[] = [trim($prelude), substr($css, $i + 1, $end - $i - 1)];
                $prelude = '';
                $i = $end;
            } elseif ($char === ';') {
                $rules[] = [trim($prelude), null];
                $prelude = '';
            } elseif ($char !== '}') { // una llave de cierre de más se ignora
                $next = $this->skip($css, $i);
                $prelude .= substr($css, $i, $next - $i + 1);
                $i = $next;
            }
        }

        if (trim($prelude) !== '') {
            $rules[] = [trim($prelude), null];
        }

        return $rules;
    }

    /** Posición de la llave que cierra el bloque abierto en $start (o el final si falta). */
    private function blockEnd(string $css, int $start): int
    {
        $depth = 0;

        for ($i = $start; $i < strlen($css); $i++) {
            $depth += match ($css[$i]) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };

            if ($depth === 0) {
                return $i;
            }

            $i = $this->skip($css, $i);
        }

        $this->warnings[] = 'The CSS has an unclosed "{".';

        return strlen($css);
    }

    /** Si en $i empieza un texto entre comillas, un escape o un paréntesis, devuelve dónde termina. */
    private function skip(string $css, int $i): int
    {
        $pattern = match ($css[$i]) {
            '"' => '~\G"(?:\\\\.|[^"\\\\\n])*"?~s',
            "'" => "~\G'(?:\\\\.|[^'\\\\\n])*'?~s",
            '\\' => '~\G\\\\.~s',
            '(' => '~\G\((?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|[^()"\']|(?R))*\)~s',
            default => null,
        };

        return $pattern && preg_match($pattern, $css, $match, 0, $i) ? $i + strlen($match[0]) - 1 : $i;
    }

    private function selectors(string $prelude): string
    {
        $selectors = [''];

        for ($i = 0; $i < strlen($prelude); $i++) {
            if ($prelude[$i] === ',') {
                $selectors[] = '';

                continue;
            }

            $next = $this->skip($prelude, $i);
            $selectors[array_key_last($selectors)] .= substr($prelude, $i, $next - $i + 1);
            $i = $next;
        }

        return implode(', ', array_map($this->selector(...), array_filter(array_map(trim(...), $selectors), filled(...))));
    }

    private function selector(string $selector): string
    {
        $scoped = preg_replace('~(?<![\w\-.#:\["\'=])selector(?![\w-])|&~', $this->scope, $selector, count: $count);

        if ($count > 0) {
            return $scoped;
        }

        $ancestor = '';

        if (preg_match('~^(?:html|:root)?(\.(?:no-)?js)(?![\w-])\s*(.*)$~s', $selector, $match)) {
            [$ancestor, $selector] = [$match[1].' ', $match[2]];
        }

        $selector = preg_replace('~^(?::root|html)\s*>?\s*(?=body(?![\w-]))~', '', $selector);
        $selector = preg_replace('~^(?::root|:host|html|body)(?![\w-])~', $this->scope, $selector, count: $count);

        return $ancestor.($count > 0 ? $selector : trim($this->scope.' '.$selector));
    }

    private function withoutExternalUrls(string $css): string
    {
        return preg_replace_callback('~url\(\s*(["\']?)(.*?)\1\s*\)~is', function (array $match): string {
            $url = trim($match[2]);

            if (! preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $url)
                || preg_match('~^data:(?:image|font)/~i', $url)
                || in_array(parse_url($url, PHP_URL_HOST), app(HtmlSanitizer::class)->ownHosts(), true)) {
                return $match[0];
            }

            $this->warnings[] = "External file removed from the CSS: {$url}. Upload it to the Media library.";

            return 'url("")';
        }, $css) ?? '';
    }
}
