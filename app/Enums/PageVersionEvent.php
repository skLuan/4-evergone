<?php

namespace App\Enums;

/** Qué originó una versión de página (WP-04). */
enum PageVersionEvent: string
{
    case Baseline = 'baseline';
    case Saved = 'saved';
    case Published = 'published';
    case Unpublished = 'unpublished';
    case Discarded = 'discarded';
    case Restored = 'restored';

    public function label(): string
    {
        return match ($this) {
            self::Baseline => 'Original',
            self::Saved => 'Draft saved',
            self::Published => 'Published',
            self::Unpublished => 'Unpublished',
            self::Discarded => 'Changes discarded',
            self::Restored => 'Restored',
        };
    }
}
