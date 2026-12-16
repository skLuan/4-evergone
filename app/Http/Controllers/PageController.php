<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    /**
     * Renderiza una página publicada. "/" sirve la página con slug "home".
     */
    public function show(?string $slug = null): View
    {
        $slug ??= Page::HOME_SLUG;

        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.show', ['page' => $page]);
    }
}
