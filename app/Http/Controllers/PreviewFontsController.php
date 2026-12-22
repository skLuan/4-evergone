<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Fuentes de la marca dentro de un CSS, para las vistas previas aisladas (ADR-0015).
 * El navegador no deja que un documento aislado cargue archivos de fuente sin CORS, y las cabeceras
 * de los archivos estáticos dependen del hosting; así funciona igual en todas partes.
 */
class PreviewFontsController extends Controller
{
    public function __invoke(): Response
    {
        $file = self::file();
        $css = $file ? (string) file_get_contents($file) : '';

        // Fuera las copias en woff: la última declarada gana. El resto queda, incluidas las variables --font-*.
        $css = (string) preg_replace('~@font-face\s*\{[^}]*\.woff["\'][^}]*\}~', '', $css);

        $css = preg_replace_callback('~url\(["\']?[^"\')]*/([\w.-]+\.woff2)["\']?\)~', function (array $match): string {
            $path = public_path('build/assets/'.$match[1]);

            return 'url("data:font/woff2;base64,'.(is_file($path) ? base64_encode((string) file_get_contents($path)) : '').'")';
        }, $css);

        return response($css, headers: ['Content-Type' => 'text/css; charset=utf-8', 'Cache-Control' => 'public, max-age=604800']);
    }

    /** Cambia con cada build, para no usar un CSS viejo de la caché. */
    public static function version(): string
    {
        return basename((string) self::file(), '.css');
    }

    private static function file(): ?string
    {
        $manifest = public_path('build/fonts-manifest.json');
        $name = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true)['style']['file'] ?? null : null;

        return $name && is_file(public_path('build/'.$name)) ? public_path('build/'.$name) : null;
    }
}
