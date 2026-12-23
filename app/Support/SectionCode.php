<?php

namespace App\Support;

use App\Filament\Blocks\HeroBlock;
use App\Filament\Blocks\HtmlBlock;

/**
 * Código de una sección HTML, tal como lo entrega la IA: <style> + HTML + <script> en un solo
 * texto (ADR-0015). La base guarda ese texto SIN limpiar: esta clase es la única salida permitida.
 */
class SectionCode
{
    private function __construct(
        public readonly string $html,
        public readonly string $css,
        public readonly string $js,
        /** @var list<string> claves de config('sections.libraries') */
        public readonly array $libraries,
        /** @var list<string> lo que se quitó o no va a funcionar, para mostrarlo en el editor */
        public readonly array $warnings,
    ) {}

    /**
     * El código de un bloque, o null si ese bloque no lleva código.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromBlock(?string $type, array $data, string $sectionId = 's1'): ?self
    {
        return match (true) {
            $type === HtmlBlock::TYPE => self::parse($data['html'] ?? null, $sectionId),
            $type === HeroBlock::TYPE && HeroBlock::usesHtml($data) => self::parse($data['html'] ?? null, $sectionId, isHero: true),
            default => null,
        };
    }

    /** @param  bool  $isHero  el hero es la única sección que conserva su <h1> */
    public static function parse(?string $code, string $sectionId = 's1', bool $isHero = false): self
    {
        $code = str_replace(["\r\n", "\r"], "\n", (string) $code);
        $styles = $scripts = $sources = $warnings = [];

        // Igual que el navegador: el contenido de style/script termina en su primera etiqueta de cierre.
        $html = preg_replace_callback(
            '~<!--.*?-->|<(style|script)\b([^>]*)>(.*?)</\1\b[^>]*>~is',
            function (array $match) use (&$styles, &$scripts, &$sources, &$warnings): string {
                $content = $match[3] ?? '';

                match (strtolower($match[1] ?? '')) {
                    'style' => $styles[] = $content,
                    'script' => self::readScript($match[2], $content, $scripts, $sources, $warnings),
                    default => null, // comentario
                };

                return '';
            },
            $code,
        );

        if ($html === null) {
            return new self('', '', '', [], ['This code could not be read. Check for unclosed tags.']);
        }

        foreach (['style', 'script'] as $tag) {
            if (preg_match("~<{$tag}\b~i", $html)) {
                $warnings[] = "A <{$tag}> tag is not closed.";
            }
        }

        $js = trim(implode("\n;\n", array_filter(array_map(trim(...), $scripts))));
        $css = SectionCss::scope(implode("\n", $styles), '[data-section="'.$sectionId.'"]');

        return new self(
            html: app(HtmlSanitizer::class)->sanitizeSection($html, keepsFirstH1: $isHero),
            css: $css['css'],
            js: $js,
            libraries: self::libraries($js, $sources),
            warnings: array_values(array_unique([...$warnings, ...$css['warnings'], ...self::h1Warnings($html, $isHero), ...self::htmlWarnings($html)])),
        );
    }

    public function hasH1(): bool
    {
        return (bool) preg_match('~<h1\b~i', $this->html);
    }

    /**
     * JS listo para imprimir dentro de <script>: en su propia función, con `section` como elemento
     * de la sección, y sin poder cerrar la etiqueta antes de tiempo.
     */
    public function runnableJs(): string
    {
        $js = str_ireplace(['</script', '<!--'], ['<\/script', '<\!--'], $this->js);

        return "(function (section) {\n{$js}\n})(document.currentScript.closest('[data-section]'));";
    }

    /** @return list<string> URLs de las librerías, en orden de carga */
    public function libraryUrls(): array
    {
        return array_map(function (string $name): string {
            $file = config("sections.libraries.{$name}.file");

            return asset($file).'?v='.(@filemtime(public_path($file)) ?: '0');
        }, $this->libraries);
    }

    /**
     * @param  list<string>  $scripts
     * @param  list<string>  $sources
     * @param  list<string>  $warnings
     */
    private static function readScript(string $attributes, string $content, array &$scripts, array &$sources, array &$warnings): void
    {
        if (preg_match('~\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $attributes, $match)) {
            $source = end($match);
            $path = (string) parse_url($source, PHP_URL_PATH);

            foreach (config('sections.libraries') as $name => $library) {
                if (preg_match($library['match'], $path)) {
                    $sources[] = $name;

                    return;
                }
            }

            $warnings[] = "External script removed: {$source}. Available libraries: ".implode(', ', array_keys(config('sections.libraries'))).'.';

            return;
        }

        $type = preg_match('~\btype\s*=\s*["\']?([^"\'\s>]+)~i', $attributes, $match) ? strtolower($match[1]) : '';

        if (! in_array($type, ['', 'module', 'text/javascript', 'application/javascript'], true)) {
            $warnings[] = "A <script type=\"{$type}\"> was removed: only JavaScript runs in a section.";

            return;
        }

        if (preg_match('~^\s*(?:import\s*[\w{*"\']|export\s)~m', $content)) {
            $warnings[] = 'import and export do not work in a section script. Use one of the available libraries.';
        }

        $scripts[] = $content;
    }

    /**
     * @param  list<string>  $sources
     * @return list<string>
     */
    private static function libraries(string $js, array $sources): array
    {
        $used = [];

        foreach (config('sections.libraries') as $name => $library) {
            if (in_array($name, $sources, true) || preg_match($library['global'], $js)) {
                $used[$name] = true;

                if (isset($library['requires'])) {
                    $used[$library['requires']] = true;
                }
            }
        }

        // Sin JS propio, una librería no hace nada.
        return $js === '' ? [] : array_values(array_intersect(array_keys(config('sections.libraries')), array_keys($used)));
    }

    /** @return list<string> */
    private static function h1Warnings(string $html, bool $isHero): array
    {
        $count = preg_match_all('~<h1\b~i', $html);

        return match (true) {
            ! $isHero && $count > 0 => ['The <h1> becomes an <h2>: only the Hero has the <h1> of the page.'],
            $isHero && $count > 1 => ['Only the first <h1> stays. The others become <h2>.'],
            $isHero && $count === 0 && trim($html) !== '' => ['This hero has no <h1>. Put the main heading in one; until then, search engines get the page title.'],
            default => [],
        };
    }

    /** @return list<string> */
    private static function htmlWarnings(string $html): array
    {
        $checks = [
            '~<[a-z][^>]*\son[a-z]+\s*=~i' => 'onclick="" and similar attributes are removed. Use addEventListener in the <script>.',
            '~<(?:form|input|select|textarea)\b~i' => 'Forms are removed. Use the site form instead.',
            '~<link\b~i' => '<link> tags are removed. The brand fonts are already loaded.',
            '~(?:href|src)\s*=\s*["\']?\s*javascript:~i' => 'javascript: links are removed.',
        ];

        $warnings = array_values(array_filter($checks, fn (string $pattern): bool => (bool) preg_match($pattern, $html), ARRAY_FILTER_USE_KEY));

        if (preg_match_all('~<(?:img|video|source|iframe)\b[^>]*?\ssrc\s*=\s*["\']?((?:https?:)?//[^"\'\s>]+)~i', $html, $matches)) {
            foreach ($matches[1] as $url) {
                if (! app(HtmlSanitizer::class)->allowsMedia($url)) {
                    $warnings[] = "External file removed: {$url}. Upload it to the Media library.";
                }
            }
        }

        return $warnings;
    }
}
