<?php

namespace App\Models;

use App\Jobs\GenerateMediaVariants;
use App\Support\PageCache;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Imagen de la biblioteca de medios (ADR-0012).
 *
 * Los bloques estructurados guardan su id en una clave `media_id` (o `*_media_id`);
 * el bloque HTML usa la URL relativa de url().
 *
 * @property int $id
 * @property string $disk
 * @property string $path
 * @property string|null $filename
 * @property int|null $width
 * @property int|null $height
 * @property string $alt
 * @property list<array{width: int, path: string}>|null $variants
 */
#[Fillable(['disk', 'path', 'filename', 'alt', 'caption', 'uploaded_by'])]
class Media extends Model
{
    use HasFactory;

    /** Anchos de las variantes WebP. Nunca se agranda una imagen. */
    public const VARIANT_WIDTHS = [640, 1024, 1600];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Metadatos del archivo cada vez que cambia.
        static::saving(function (Media $media): void {
            if (! $media->isDirty('path') || ! $media->storage()->exists($media->path)) {
                return;
            }

            $absolute = $media->storage()->path($media->path);
            [$width, $height] = getimagesize($absolute) ?: [null, null];

            $media->forceFill([
                'mime_type' => $media->storage()->mimeType($media->path),
                'size' => $media->storage()->size($media->path),
                'width' => $width,
                'height' => $height,
                'variants' => null,
            ]);
        });

        // Si se reemplaza el archivo, el anterior sobra.
        static::updated(function (Media $media): void {
            if ($media->wasChanged('path') && filled($media->getOriginal('path'))) {
                $media->storage()->delete($media->getOriginal('path'));
            }
        });

        static::saved(function (Media $media): void {
            if ($media->wasChanged('path') || $media->wasRecentlyCreated) {
                GenerateMediaVariants::dispatch($media);
            }
        });

        static::deleted(function (Media $media): void {
            $media->storage()->delete($media->path);
            $media->storage()->deleteDirectory('media/variants/'.$media->id);
        });

        // Las páginas en caché llevan el alt, la URL y las variantes de la imagen.
        static::saved(PageCache::flush(...));
        static::deleted(PageCache::flush(...));
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function storage(): Filesystem
    {
        return Storage::disk($this->disk);
    }

    /** URL relativa: no cambia entre local, staging y producción (contenido portable). */
    public function url(?string $path = null): string
    {
        return '/storage/'.ltrim($path ?? $this->path, '/');
    }

    /** Variante más pequeña que cubre $width, o el original si no hay variantes todavía. */
    public function src(int $width = 1024): string
    {
        $variant = collect($this->variants ?? [])
            ->sortBy('width')
            ->first(fn (array $variant) => $variant['width'] >= $width)
            ?? collect($this->variants ?? [])->sortByDesc('width')->first();

        return $this->url($variant['path'] ?? null);
    }

    public function srcset(): ?string
    {
        if (blank($this->variants)) {
            return null;
        }

        return collect($this->variants)
            ->sortBy('width')
            ->map(fn (array $variant) => $this->url($variant['path']).' '.$variant['width'].'w')
            ->implode(', ');
    }

    /** Páginas cuyos bloques, publicados o pendientes, referencian esta imagen. */
    public function pagesUsing(): Collection
    {
        return Page::query()->get(['id', 'title', 'slug', 'blocks', 'draft'])
            ->filter(fn (Page $page) => self::referencesIn([$page->blocks ?? [], $page->draft ?? []], $this->id))
            ->values();
    }

    /** @param array<mixed> $data */
    public static function referencesIn(array $data, int $id): bool
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match('/(^|_)media_id$/', $key) && (int) $value === $id) {
                return true;
            }

            if (is_array($value) && self::referencesIn($value, $id)) {
                return true;
            }
        }

        return false;
    }

    /** Opciones para el selector de imagen de los bloques: "alt (archivo)". */
    public static function pickerOptions(): array
    {
        return self::query()->latest()->get(['id', 'alt', 'filename'])
            ->mapWithKeys(fn (Media $media) => [$media->id => $media->alt.($media->filename ? " ({$media->filename})" : '')])
            ->all();
    }
}
