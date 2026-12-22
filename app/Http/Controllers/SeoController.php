<?php

namespace App\Http\Controllers;

use App\Enums\PageVersionEvent;
use App\Models\Page;
use Illuminate\Http\Response;

/** robots.txt y sitemap.xml (ADR-0006). */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /preview/', '', 'Sitemap: '.Page::siteUrl('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        // updated_at también cambia al guardar un borrador; la fecha útil es la de la última publicación.
        $pages = Page::query()
            ->published()
            ->where('noindex', false)
            ->withMax(['versions as last_published_at' => fn ($query) => $query->where('event', PageVersionEvent::Published->value)], 'created_at')
            ->orderBy('id')
            ->get()
            // Si la canónica es otra URL, la que se indexa es esa.
            ->filter(fn (Page $page): bool => $page->canonicalUrl() === $page->url());

        return response()
            ->view('sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
