<?php

namespace App\Support;

use App\Filament\Blocks\FaqBlock;
use App\Models\Page;

/**
 * JSON-LD de una página (ADR-0006): un solo @graph con el negocio, el sitio, la página,
 * las migas y, si aplica, el servicio y las preguntas frecuentes.
 *
 * schema.org no tiene un tipo "PestControl": se usa HomeAndConstructionBusiness, el subtipo de
 * LocalBusiness para servicios a propiedades.
 */
class StructuredData
{
    /** @return array<string, mixed> */
    public static function for(Page $page): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter([
                self::business(),
                self::website(),
                self::webPage($page),
                self::service($page),
                self::breadcrumbs($page),
                self::faq($page),
            ])),
        ];
    }

    /** Seguro dentro de <script>: escapa <, > y &. */
    public static function toJson(Page $page): string
    {
        return json_encode(
            self::for($page),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );
    }

    private static function id(string $fragment): string
    {
        return Page::siteUrl('/').'#'.$fragment;
    }

    /** @return array<string, mixed> */
    private static function business(): array
    {
        $site = config('site');

        return [
            '@type' => ['LocalBusiness', 'HomeAndConstructionBusiness'],
            '@id' => self::id('business'),
            'name' => $site['name'],
            'description' => $site['tagline'].' serving '.$site['service_area'],
            'url' => Page::siteUrl('/'),
            'telephone' => $site['phone']['e164'],
            'email' => $site['email'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $site['address']['street'],
                'addressLocality' => $site['address']['city'],
                'addressRegion' => $site['address']['region'],
                'postalCode' => $site['address']['postal_code'],
                'addressCountry' => $site['address']['country'],
            ],
            'openingHoursSpecification' => array_map(fn (array $hours): array => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $hours['schema_days'],
                'opens' => $hours['open'],
                'closes' => $hours['close'],
            ], $site['hours']),
            'areaServed' => self::areaServed(),
            'identifier' => [
                '@type' => 'PropertyValue',
                'name' => 'Florida pest control license',
                'value' => $site['license'],
            ],
            'sameAs' => array_values($site['social']),
        ];
    }

    /** @return list<array<string, string>> */
    private static function areaServed(): array
    {
        return [
            ['@type' => 'AdministrativeArea', 'name' => 'Palm Beach County, FL'],
            ['@type' => 'City', 'name' => 'West Palm Beach, FL'],
        ];
    }

    /** @return array<string, mixed> */
    private static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::id('website'),
            'url' => Page::siteUrl('/'),
            'name' => config('site.name'),
            'publisher' => ['@id' => self::id('business')],
        ];
    }

    /** @return array<string, mixed> */
    private static function webPage(Page $page): array
    {
        return array_filter([
            // "Service" describe el servicio, no la página: va en su propio nodo.
            '@type' => in_array($page->schema_type, ['AboutPage', 'ContactPage'], true) ? $page->schema_type : 'WebPage',
            '@id' => $page->canonicalUrl().'#webpage',
            'url' => $page->canonicalUrl(),
            'name' => $page->documentTitle(),
            'description' => $page->metaDescription(),
            'inLanguage' => 'en-US',
            'isPartOf' => ['@id' => self::id('website')],
            'about' => ['@id' => self::id('business')],
            'breadcrumb' => $page->isHome() ? null : ['@id' => $page->canonicalUrl().'#breadcrumb'],
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function service(Page $page): ?array
    {
        if ($page->schema_type !== 'Service') {
            return null;
        }

        return array_filter([
            '@type' => 'Service',
            '@id' => $page->canonicalUrl().'#service',
            'name' => $page->title,
            'serviceType' => $page->title,
            'description' => $page->metaDescription(),
            'url' => $page->canonicalUrl(),
            'provider' => ['@id' => self::id('business')],
            'areaServed' => self::areaServed(),
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function breadcrumbs(Page $page): ?array
    {
        if ($page->isHome()) {
            return null;
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => $page->canonicalUrl().'#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Page::siteUrl('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $page->title, 'item' => $page->canonicalUrl()],
            ],
        ];
    }

    /** Una sola FAQPage por página, aunque haya varios bloques. @return array<string, mixed>|null */
    private static function faq(Page $page): ?array
    {
        $questions = collect($page->blocks ?? [])
            ->where('type', FaqBlock::TYPE)
            ->flatMap(fn (array $block): array => $block['data']['items'] ?? [])
            ->filter(fn (array $item): bool => filled($item['question'] ?? null) && filled($item['answer'] ?? null))
            ->map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ])
            ->values();

        return $questions->isEmpty() ? null : [
            '@type' => 'FAQPage',
            '@id' => $page->canonicalUrl().'#faq',
            'mainEntity' => $questions->all(),
        ];
    }
}
