<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanea el HTML de los bloques de diseñadores (ADR-0003, ADR-0010).
 *
 * Construye su PROPIA configuración: no resolver HtmlSanitizerInterface del contenedor,
 * porque Filament lo registra con una config para su RichEditor que permite `style`.
 * La lista de elementos sigue docs/designers/brief.md: si cambias una, cambia la otra.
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
        'img' => ['src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding'],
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
    private function ownHosts(): array
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return array_values(array_filter([$host, 'www.4-evergone.com', '4-evergone.com']));
    }
}
