<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica la tabla `redirects` (ADR-0006). Es middleware global, no del grupo web, para cubrir
 * también URLs viejas que no coinciden con ninguna ruta (por ejemplo, con varios segmentos).
 */
class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = Redirect::normalizePath($request->decodedPath());

        if (Redirect::isReserved($path) || ! $redirect = Redirect::query()->where('from_path', $path)->first()) {
            return $next($request);
        }

        // Sin tocar updated_at: una visita no es una edición.
        $redirect->newQuery()->whereKey($redirect->getKey())->toBase()->increment('hits');

        return redirect()->to($redirect->target($request->getQueryString()), $redirect->status_code);
    }
}
