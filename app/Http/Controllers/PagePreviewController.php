<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

/** Vista previa del contenido sin publicar de una página, o de una versión anterior (WP-04). */
class PagePreviewController extends Controller
{
    public const MINUTES = 30;

    /** Desde el panel: crea la URL firmada en el momento del clic para que nunca salga vencida. */
    public function open(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user() && Gate::allows('view', $page), 403);

        return redirect(URL::temporarySignedRoute(
            'pages.preview',
            now()->addMinutes(self::MINUTES),
            array_filter(['page' => $page->getKey(), 'version' => $request->integer('version')]),
            absolute: false,
        ));
    }

    public function show(Request $request, Page $page): Response
    {
        $version = $request->filled('version')
            ? $page->versions()->findOrFail($request->integer('version'))
            : null;

        $copy = $page->previewCopy($version);
        $copy->noindex = true;

        return response()
            ->view('pages.show', ['page' => $copy, 'isPreview' => true])
            ->withHeaders([
                // El borrador puede traer JS sin revisar y esta URL comparte dominio con el panel:
                // sin allow-same-origin no ve la sesión de quien la abre (ADR-0015). No quitar.
                'Content-Security-Policy' => 'sandbox allow-scripts allow-popups',
                'X-Robots-Tag' => 'noindex, nofollow',
                'Cache-Control' => 'no-store, private',
                'Referrer-Policy' => 'same-origin',
            ]);
    }
}
