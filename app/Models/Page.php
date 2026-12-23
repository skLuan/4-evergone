<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Enums\PageVersionEvent;
use App\Filament\Blocks\HeroBlock;
use App\Support\PageCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Página del sitio público. El cuerpo es una lista ordenada de bloques
 * `{ type, data }` (ADR-0002). Header y footer vienen del tema.
 *
 * Las columnas de contenido son lo que ve el público cuando la página está publicada.
 * Editar una página publicada guarda los cambios en `draft` hasta que un admin los
 * publica (ADR-0014). Desde el panel, usar saveContent() y publish(), no update().
 *
 * @property string $title
 * @property string $slug
 * @property PageStatus $status
 * @property array<int, array{type: string, data: array<string, mixed>}>|null $blocks
 * @property array<string, mixed>|null $draft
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

    /** Lo que se edita, se versiona y se publica. */
    public const CONTENT = [
        'title', 'slug', 'blocks', 'meta_title', 'meta_description',
        'og_image', 'canonical_url', 'noindex', 'schema_type',
    ];

    protected $attributes = [
        'status' => 'draft',
        'noindex' => false,
    ];

    private PageVersionEvent $versionEvent = PageVersionEvent::Saved;

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'blocks' => 'array',
            'draft' => 'array',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Páginas anteriores a page_versions (o sembradas): guarda el original antes del primer cambio.
        static::updating(function (Page $page): void {
            if ($page->versions()->exists()) {
                return;
            }

            $original = (new static)->setRawAttributes($page->getRawOriginal());

            $page->recordVersion(PageVersionEvent::Baseline, $original->workingContent(), [
                'user_id' => null,
                'created_at' => $original->updated_at,
            ]);
        });

        static::saved(function (Page $page): void {
            $event = $page->versionEvent;
            $page->versionEvent = PageVersionEvent::Saved;

            if ($page->wasRecentlyCreated && $page->isPublished() && ! $page->versions()->exists()) {
                $event = PageVersionEvent::Published;
            }

            $content = $page->workingContent();
            $latest = $page->versions()->latest('id')->first();

            // Guardar sin cambios no llena el historial.
            if ($event === PageVersionEvent::Saved && $latest && self::sameContent($latest->content(), $content)) {
                return;
            }

            $page->recordVersion($event, $content);
        });

        static::saved(PageCache::flush(...));
        static::deleted(PageCache::flush(...));
    }

    /** @return HasMany<PageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class);
    }

    /** @param Builder<Page> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PageStatus::Published->value);
    }

    public function isPublished(): bool
    {
        return $this->status === PageStatus::Published;
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft !== null;
    }

    public function isHome(): bool
    {
        return $this->slug === self::HOME_SLUG;
    }

    /** Ruta pública: la home vive en "/". */
    public function path(): string
    {
        return self::pathFor($this->slug);
    }

    private static function pathFor(string $slug): string
    {
        return $slug === self::HOME_SLUG ? '/' : '/'.$slug;
    }

    /**
     * URL absoluta con el dominio de APP_URL, no el del request: canónicas, sitemap y JSON-LD
     * deben ser iguales aunque alguien entre por otro host.
     */
    public static function siteUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public function url(): string
    {
        return self::siteUrl($this->path());
    }

    public function canonicalUrl(): string
    {
        return $this->canonical_url ?: $this->url();
    }

    /** Título del documento: nunca repite la marca (ADR-0006). */
    public function documentTitle(): string
    {
        if (filled($this->meta_title)) {
            return $this->meta_title;
        }

        return $this->title.' | '.config('site.name');
    }

    /** Si nadie escribió la descripción, usa el subtítulo del hero. */
    public function metaDescription(): ?string
    {
        return $this->meta_description
            ?: Str::limit(Str::squish((string) ($this->hero()['subheading'] ?? '')), 160, preserveWords: true)
            ?: null;
    }

    /** Imagen para redes: la elegida en SEO o, si no hay, la del hero. */
    public function socialImageUrl(): ?string
    {
        $image = $this->og_image ?: Media::query()->find($this->hero()['media_id'] ?? null)?->url();

        return match (true) {
            blank($image) => null,
            (bool) preg_match('~^https?://~i', $image) => $image,
            default => self::siteUrl($image),
        };
    }

    /** Campos del hero. Uno en HTML puede guardar campos viejos que nadie ve: no cuentan. @return array<string, mixed> */
    private function hero(): array
    {
        $data = collect($this->blocks ?? [])->firstWhere('type', HeroBlock::TYPE)['data'] ?? [];

        return HeroBlock::usesHtml($data) ? [] : $data;
    }

    /**
     * Contenido más reciente: el borrador pendiente si existe; si no, las columnas.
     *
     * @return array<string, mixed>
     */
    public function workingContent(): array
    {
        return [...$this->only(self::CONTENT), ...($this->draft ?? [])];
    }

    /** Copia sin guardar con el contenido indicado (por defecto, el más reciente). Para la preview. */
    public function previewCopy(?PageVersion $version = null): self
    {
        $copy = $this->replicate(['draft']);
        $copy->fill($version?->content() ?? $this->workingContent());

        return $copy;
    }

    /**
     * Guarda una edición. Si la página está publicada, el público no ve nada hasta publish().
     *
     * @param  array<string, mixed>  $content
     */
    public function saveContent(array $content, PageVersionEvent $event = PageVersionEvent::Saved): void
    {
        $content = [...$this->workingContent(), ...Arr::only($content, self::CONTENT)];

        if ($this->isPublished()) {
            $hasChanges = ! self::sameContent($content, $this->only(self::CONTENT));
            $this->forceFill(['draft' => $hasChanges ? $content : null]);
        } else {
            $this->fill($content);
        }

        $this->persist($event);
    }

    /** Pone en línea el contenido más reciente. La autorización la hace PagePolicy::publish(). */
    public function publish(): void
    {
        $previousSlug = $this->lastPublicSlug();

        $this->fill($this->workingContent());
        $this->forceFill([
            'draft' => null,
            'status' => PageStatus::Published,
            'published_at' => $this->published_at ?? now(),
        ]);

        DB::transaction(function () use ($previousSlug): void {
            $this->persist(PageVersionEvent::Published);
            $this->syncRedirects($previousSlug);
        });
    }

    /** Slug con el que el público conoció la página por última vez, aunque ahora esté sin publicar. */
    private function lastPublicSlug(): ?string
    {
        return $this->isPublished()
            ? $this->getOriginal('slug')
            : $this->versions()->where('event', PageVersionEvent::Published->value)->latest('id')->first()?->content()['slug'] ?? null;
    }

    /** Si cambió el slug, la URL anterior redirige a la nueva (ADR-0006). */
    private function syncRedirects(?string $previousSlug): void
    {
        // Una redirección gana a la página: si apuntaba desde esta ruta, la dejaría inaccesible.
        Redirect::query()->where('from_path', $this->path())->delete();

        if ($previousSlug === null || $previousSlug === $this->slug || $previousSlug === self::HOME_SLUG) {
            return;
        }

        // Otra página pudo ocupar la URL anterior mientras esta estaba sin publicar.
        if (self::query()->published()->where('slug', $previousSlug)->exists()) {
            return;
        }

        Redirect::pageMoved(self::pathFor($previousSlug), $this->path());
    }

    /** Saca la página del aire y conserva los cambios pendientes. */
    public function unpublish(): void
    {
        $this->fill($this->withFreeSlug($this->workingContent()));
        $this->forceFill(['draft' => null, 'status' => PageStatus::Draft]);

        $this->persist(PageVersionEvent::Unpublished);
    }

    public function discardChanges(): void
    {
        $this->forceFill(['draft' => null]);

        $this->persist(PageVersionEvent::Discarded);
    }

    /** Trae una versión como contenido actual. Si la página está publicada, queda como cambio pendiente. */
    public function restoreVersion(PageVersion $version): void
    {
        $this->saveContent($this->withFreeSlug($version->content()), PageVersionEvent::Restored);
    }

    private function persist(PageVersionEvent $event): void
    {
        $this->versionEvent = $event;

        DB::transaction(fn () => $this->save());
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>  $attributes
     */
    private function recordVersion(PageVersionEvent $event, array $content, array $attributes = []): void
    {
        $this->versions()->create([
            'user_id' => auth()->id(),
            'event' => $event,
            'blocks' => $content['blocks'],
            'meta' => Arr::except($content, 'blocks'),
            ...$attributes,
        ]);
    }

    /**
     * Si otra página ya ocupa el slug, conserva el actual.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private function withFreeSlug(array $content): array
    {
        $taken = self::query()->whereKeyNot($this->getKey())->where('slug', $content['slug'])->exists();

        return $taken ? [...$content, 'slug' => $this->slug] : $content;
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private static function sameContent(array $a, array $b): bool
    {
        return self::normalize($a) === self::normalize($b);
    }

    /**
     * Evita ver cambios donde no los hay: MySQL reordena las claves JSON, el formulario agrega
     * campos vacíos o apagados y el editor de código normaliza los saltos de línea.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private static function normalize(array $content): array
    {
        $values = array_map(
            fn (mixed $value): mixed => is_string($value) ? str_replace("\r\n", "\n", $value) : $value,
            Arr::dot($content),
        );

        return Arr::sortRecursive(array_filter(
            $values,
            fn (mixed $value, string $key): bool => ! in_array($value, [null, '', []], true)
                && ! ($value === false && str_ends_with($key, '.js_off'))
                && ! ($value === HeroBlock::FIELDS && str_ends_with($key, '.data.format')),
            ARRAY_FILTER_USE_BOTH,
        ));
    }
}
