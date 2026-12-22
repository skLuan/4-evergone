<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Redirección administrable (ADR-0006). La aplica el middleware HandleRedirects antes de
 * resolver páginas, así que una redirección siempre gana a una página con la misma ruta.
 *
 * @property string $from_path Ruta normalizada: minúsculas, con "/" inicial y sin "/" final
 * @property string $to_path Ruta del sitio o URL completa
 * @property int $status_code
 * @property int $hits
 */
#[Fillable(['from_path', 'to_path', 'status_code'])]
class Redirect extends Model
{
    /** Primer segmento de rutas del sistema: nunca se redirigen. */
    private const RESERVED = ['admin', 'livewire*', 'filament', 'storage', 'build', 'up', 'preview', 'robots.txt', 'sitemap.xml'];

    protected $attributes = [
        'status_code' => 301,
        'hits' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
        ];
    }

    /** @return Attribute<string, string> */
    protected function fromPath(): Attribute
    {
        return Attribute::set(fn (string $value): string => self::pathFromInput($value));
    }

    public static function normalizePath(string $path): string
    {
        return '/'.trim(mb_strtolower($path), '/');
    }

    /** Acepta lo que alguien pegaría en el panel: una ruta o la URL completa del sitio anterior. */
    public static function pathFromInput(string $value): string
    {
        $value = trim($value);
        $path = preg_match('~^https?://~i', $value)
            ? (string) parse_url($value, PHP_URL_PATH)
            : (string) preg_replace('/[?#].*$/s', '', $value);

        return self::normalizePath(rawurldecode($path));
    }

    public static function isReserved(string $path): bool
    {
        return $path === '/' || Str::is(self::RESERVED, explode('/', ltrim($path, '/'))[0]);
    }

    /** Si se guardara $from → $to, ¿el visitante terminaría dando vueltas? */
    public static function wouldLoop(string $from, string $to, ?int $ignoreId = null): bool
    {
        $from = self::pathFromInput($from);
        $seen = [];

        while (($path = self::internalPath($to)) !== null && ! in_array($path, $seen, true)) {
            if ($path === $from) {
                return true;
            }

            $seen[] = $path;
            $to = self::query()->whereKeyNot($ignoreId)->where('from_path', $path)->value('to_path') ?? '';
        }

        return false;
    }

    /** La página se movió: la URL anterior lleva a la nueva, sin cadenas ni ciclos. */
    public static function pageMoved(string $from, string $to): void
    {
        self::query()->where('to_path', $from)->update(['to_path' => $to]);
        self::query()->where('from_path', $to)->delete();
        self::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => 301]);
    }

    /** Destino con la query del visitante (utm_*, gclid), para no perder la atribución. */
    public function target(?string $query): string
    {
        if (blank($query)) {
            return $this->to_path;
        }

        [$url, $fragment] = array_pad(explode('#', $this->to_path, 2), 2, null);

        return $url.(str_contains($url, '?') ? '&' : '?').$query.($fragment === null ? '' : '#'.$fragment);
    }

    /** Ruta si $to apunta a este sitio; null si es externo o vacío. */
    private static function internalPath(string $to): ?string
    {
        if ($to === '') {
            return null;
        }

        if (preg_match('~^https?://~i', $to)
            && strcasecmp((string) parse_url($to, PHP_URL_HOST), (string) parse_url(config('app.url'), PHP_URL_HOST)) !== 0) {
            return null;
        }

        return self::pathFromInput($to);
    }
}
