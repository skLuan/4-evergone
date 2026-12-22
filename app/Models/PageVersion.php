<?php

namespace App\Models;

use App\Enums\PageVersionEvent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Foto del contenido de una página en un momento dado. Las crea Page; nunca se editan.
 *
 * @property int $id
 * @property int $page_id
 * @property int|null $user_id
 * @property PageVersionEvent $event
 * @property array<int, array{type: string, data: array<string, mixed>}>|null $blocks
 * @property array<string, mixed> $meta
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'event', 'blocks', 'meta', 'created_at'])]
class PageVersion extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'event' => PageVersionEvent::class,
            'blocks' => 'array',
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, mixed> */
    public function content(): array
    {
        return [...$this->meta, 'blocks' => $this->blocks];
    }
}
