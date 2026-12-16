<?php

namespace App\Models;

use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Página del sitio público. El cuerpo es una lista ordenada de bloques
 * `{ type, data }` (ADR-0002). Header y footer vienen del tema.
 *
 * @property string $title
 * @property string $slug
 * @property PageStatus $status
 * @property array<int, array{type: string, data: array<string, mixed>}>|null $blocks
 */
#[Fillable([
    'title',
    'slug',
    'status',
    'blocks',
    'meta_title',
    'meta_description',
    'og_image',
    'canonical_url',
    'noindex',
    'schema_type',
    'published_at',
])]
class Page extends Model
{
    use HasFactory;

    public const HOME_SLUG = 'home';

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'blocks' => 'array',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** @param Builder<Page> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PageStatus::Published->value);
    }

    public function isHome(): bool
    {
        return $this->slug === self::HOME_SLUG;
    }

    /** Ruta pública: la home vive en "/". */
    public function path(): string
    {
        return $this->isHome() ? '/' : '/'.$this->slug;
    }

    /** Título del documento: nunca repite la marca (ADR-0006). */
    public function documentTitle(): string
    {
        if (filled($this->meta_title)) {
            return $this->meta_title;
        }

        return $this->title.' | '.config('site.name');
    }
}
