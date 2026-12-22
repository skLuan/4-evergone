<?php

namespace App\Jobs;

use App\Models\Media;
use App\Support\PageCache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

/**
 * Genera variantes WebP de una imagen (ADR-0012): 640, 1024 y 1600 px de ancho,
 * sin agrandar. Si la imagen es más angosta que 640 px se genera una sola, a su ancho.
 */
class GenerateMediaVariants implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Media $media) {}

    public function handle(): void
    {
        $media = $this->media->fresh();
        $storage = $media?->storage();

        if (! $media || ! $storage->exists($media->path)) {
            return;
        }

        $manager = ImageManager::usingDriver(Driver::class);
        $original = $storage->get($media->path);
        $originalWidth = $media->width ?: $manager->decodeBinary($original)->width();

        $widths = array_filter(Media::VARIANT_WIDTHS, fn (int $width) => $width <= $originalWidth) ?: [$originalWidth];
        $directory = 'media/variants/'.$media->id;

        // Borra variantes anteriores (por si se reemplazó el archivo).
        $storage->deleteDirectory($directory);

        $variants = [];

        foreach ($widths as $width) {
            $encoded = $manager->decodeBinary($original)
                ->scaleDown(width: $width)
                ->encode(new WebpEncoder(quality: 80, strip: true));

            $path = "{$directory}/{$width}.webp";
            $storage->put($path, (string) $encoded, 'public');
            $variants[] = ['width' => $width, 'path' => $path];
        }

        $media->forceFill(['variants' => $variants])->saveQuietly();

        // saveQuietly() no dispara eventos.
        PageCache::flush();
    }
}
