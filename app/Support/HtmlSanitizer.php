<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanea el HTML de los bloques de diseñadores (ADR-0003, ADR-0011).
 *
 * Construye su PROPIA configuración: no resolver HtmlSanitizerInterface del contenedor,
 * porque Filament lo registra con una config para su RichEditor que permite `style`.
 * La lista de elementos sigue docs/designers/brief.md: si cambias una, cambia la otra.
 *
 * sanitize() es para texto enriquecido. sanitizeSection() es para el HTML de una sección, que
 * también puede llevar lo que necesitan las animaciones; llamarlo solo desde SectionCode (ADR-0015).
 */
class HtmlSanitizer
{
    /** Atributos que cualquier elemento permitido puede llevar. */
    private const GLOBAL_ATTRIBUTES = [
        'class', 'id', 'title', 'role', 'lang', 'dir',
        'aria-label', 'aria-labelledby', 'aria-describedby', 'aria-hidden',
    ];

    /** @var array<string, list<string>> elemento => atributos propios (además de los globales) */
    private const ELEMENTS = [
        'section' => [], 'article' => [], 'aside' => [], 'header' => [], 'footer' => [], 'nav' => [],
        'div' => [], 'span' => [], 'p' => [], 'br' => [], 'hr' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'strong' => [], 'em' => [], 'b' => [], 'i' => [], 'small' => [], 'sup' => [], 'sub' => [], 'mark' => [],
        'ul' => [], 'ol' => ['start', 'reversed'], 'li' => [], 'dl' => [], 'dt' => [], 'dd' => [],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding', 'fetchpriority'],
        'picture' => [], 'source' => ['srcset', 'sizes', 'media', 'type', 'width', 'height'],
        'figure' => [], 'figcaption' => [], 'blockquote' => ['cite'], 'cite' => [], 'q' => [],
        'table' => [], 'caption' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['scope', 'colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'details' => ['open'], 'summary' => [],
        'iframe' => ['src', 'width', 'height', 'loading', 'allow', 'allowfullscreen', 'referrerpolicy'],
    ];

    /** Se eliminan con todo su contenido (no solo la etiqueta). */
    private const DROPPED = ['script', 'style', 'link', 'meta', 'noscript', 'template', 'object', 'embed', 'form', 'svg', 'math'];

    /** Hosts de los que se aceptan iframes e imágenes absolutas (además del propio sitio). */
    public const EMBED_HOSTS = ['www.youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'www.google.com'];

    /** Además de lo anterior, solo en secciones HTML (ADR-0015). */
    private const SECTION_ATTRIBUTES = ['style', 'tabindex', 'hidden', 'inert'];

    /** @var array<string, list<string>> */
    private const SECTION_ELEMENTS = [
        'button' => ['type', 'disabled'], 'canvas' => ['width', 'height'], 'address' => [], 'time' => ['datetime'],
        'video' => ['src', 'poster', 'width', 'height', 'autoplay', 'muted', 'loop', 'playsinline', 'controls', 'preload'],
        'source' => ['src', 'srcset', 'sizes', 'media', 'type', 'width', 'height'],
        'svg' => [], 'g' => [], 'path' => [], 'circle' => [], 'ellipse' => [], 'line' => [], 'polyline' => [], 'polygon' => [],
        'rect' => [], 'defs' => [], 'lineargradient' => [], 'radialgradient' => [], 'stop' => [], 'clippath' => [], 'mask' => [],
        'text' => [], 'tspan' => [],
    ];

    /** Atributos de dibujo de los SVG, en minúsculas como los entrega el parser. */
    private const SVG_ATTRIBUTES = [
        'xmlns', 'viewbox', 'preserveaspectratio', 'width', 'height', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry',
        'd', 'points', 'pathlength', 'transform', 'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'clip-path', 'mask', 'opacity',
        'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity',
        'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'text-anchor', 'font-size', 'focusable',
    ];

    private ?SymfonySanitizer $sanitizer = null;

    public function sanitize(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        // Una sola <h1> por página (AGENTS.md regla 2): la del diseñador baja a <h2>.
        $html = preg_replace('/<(\/?)h1\b/i', '<$1h2', $html);

        return trim($this->sanitizer()->sanitize($html));
    }

    /** @param  bool  $keepsFirstH1  solo para el hero, que pone el <h1> de la página */
    public function sanitizeSection(string $html, bool $keepsFirstH1 = false): string
    {
        $config = $this->config();
        $attributes = [...self::GLOBAL_ATTRIBUTES, ...self::SECTION_ATTRIBUTES];

        // Symfony no acepta comodines: se permiten por nombre los data-* y aria-* que trae este HTML.
        preg_match_all('~\s((?:data|aria)-[a-z0-9_.:-]+)~i', $html, $matches);
        $attributes = array_values(array_unique([...$attributes, ...array_map(strtolower(...), $matches[1])]));

        foreach (self::SECTION_ELEMENTS as $element => $own) {
            $isSvg = $own === [] && ! in_array($element, ['address'], true);
            $config = $config->allowElement($element, [...$attributes, ...$own, ...($isSvg ? self::SVG_ATTRIBUTES : [])]);
        }

        foreach (array_diff_key(self::ELEMENTS, self::SECTION_ELEMENTS) as $element => $own) {
            $config = $config->allowElement($element, [...$attributes, ...$own]);
        }

        if ($keepsFirstH1) {
            $config = $config->allowElement('h1', $attributes);
        }

        $seen = ['' => 0, '/' => 0];
        $html = preg_replace_callback('/<(\/?)h1\b/i', function (array $match) use (&$seen, $keepsFirstH1): string {
            return $keepsFirstH1 && $seen[$match[1]]++ === 0 ? $match[0] : "<{$match[1]}h2";
        }, $html);

        return trim((new SymfonySanitizer($config))->sanitize($html));
    }

    /** Si una imagen, video o iframe absoluto se conserva. */
    public function allowsMedia(string $url): bool
    {
        return in_array(parse_url($url, PHP_URL_HOST), [...self::EMBED_HOSTS, ...$this->ownHosts()], true);
    }

    private function sanitizer(): SymfonySanitizer
    {
        return $this->sanitizer ??= new SymfonySanitizer($this->config());
    }

    private function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['https'])
            ->allowMediaHosts([...self::EMBED_HOSTS, ...$this->ownHosts()])
            ->allowRelativeMedias()
            ->withMaxInputLength(500_000);

        foreach (self::ELEMENTS as $element => $attributes) {
            $config = $config->allowElement($element, [...self::GLOBAL_ATTRIBUTES, ...$attributes]);
        }

        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        return $config;
    }

    /** @return list<string> */
    public function ownHosts(): array
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return array_values(array_filter([$host, 'www.4-evergone.com', '4-evergone.com']));
    }
}
