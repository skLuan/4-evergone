<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Caché del HTML de las páginas públicas (WP-05).
 *
 * La clave incluye una "generación" global: flush() la cambia y todo lo anterior deja de usarse.
 * Se invalida todo a la vez porque una imagen puede estar en cualquier página, y porque así un
 * render que empezó antes de publicar nunca queda guardado como si fuera el nuevo.
 *
 * El HTML guardado es el mismo para todos los visitantes: no puede llevar token CSRF ni datos
 * de sesión.
 */
class PageCache
{
    private const GENERATION = 'pages:generation';

    /** @param Closure(): string $render */
    public static function remember(string $slug, Closure $render): string
    {
        if (! config('site.page_cache')) {
            return $render();
        }

        // El host va en la clave porque las URLs de los assets salen del request.
        $key = 'pages:'.sha1(implode('|', [
            Cache::get(self::GENERATION, '0'),
            request()->getSchemeAndHttpHost(),
            $slug,
            // Apagar el JS de las secciones (ADR-0015) tiene efecto sin esperar a limpiar la caché.
            config('sections.js_enabled') ? 'js' : 'no-js',
        ]));

        return Cache::remember($key, now()->addDay(), $render);
    }

    public static function flush(): void
    {
        DB::afterCommit(fn () => Cache::forever(self::GENERATION, (string) Str::uuid()));
    }
}
