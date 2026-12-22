<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\PageCache;
use Illuminate\Http\Response;

class PageController extends Controller
{
    /**
     * Renderiza una página publicada. "/" sirve la página con slug "home".
     */
    public function show(?string $slug = null): Response
    {
        $slug ??= Page::HOME_SLUG;

        // Un 404 lanza excepción dentro del closure, así que no se guarda.
        return response(PageCache::remember($slug, function () use ($slug): string {
            $page = Page::query()
                ->published()
                ->where('slug', $slug)
                ->firstOrFail();

            return view('pages.show', ['page' => $page])->render();
        }));
    }
}
