<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Crea un PNG real en el disco public (usar con Storage::fake('public') en tests).
 *
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    protected $model = Media::class;

    public function definition(): array
    {
        return [
            'disk' => 'public',
            'path' => fn () => self::storeImage(2000, 1200),
            'filename' => 'lawn.png',
            'alt' => $this->faker->sentence(4),
        ];
    }

    public function size(int $width, int $height): static
    {
        return $this->state(['path' => fn () => self::storeImage($width, $height)]);
    }

    public static function storeImage(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 26, 74, 46));

        ob_start();
        imagepng($image);
        $png = ob_get_clean();

        $path = 'media/'.now()->format('Y/m').'/'.Str::random(10).'.png';
        Storage::disk('public')->put($path, $png);

        return $path;
    }
}
