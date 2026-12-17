<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_upload_records_dimensions_and_generates_webp_variants(): void
    {
        $media = Media::factory()->size(2000, 1200)->create()->fresh();

        $this->assertSame([2000, 1200], [$media->width, $media->height]);
        $this->assertSame('image/png', $media->mime_type);
        $this->assertSame([640, 1024, 1600], array_column($media->variants, 'width'));

        foreach ($media->variants as $variant) {
            Storage::disk('public')->assertExists($variant['path']);
            $this->assertStringEndsWith('.webp', $variant['path']);
        }
    }

    public function test_small_images_are_never_upscaled(): void
    {
        $media = Media::factory()->size(300, 200)->create()->fresh();

        $this->assertSame([300], array_column($media->variants, 'width'));
    }

    public function test_urls_are_relative_so_content_survives_a_domain_change(): void
    {
        $media = Media::factory()->create()->fresh();

        $this->assertStringStartsWith('/storage/media/variants/', $media->src());
        $this->assertStringStartsWith('/storage/media/', $media->url());
    }

    public function test_component_renders_responsive_lazy_image_with_alt(): void
    {
        $media = Media::factory()->create(['alt' => 'Edged turf at an HOA entrance'])->fresh();

        $html = Blade::render('<x-media :id="$id" />', ['id' => $media->id]);

        $this->assertStringContainsString('alt="Edged turf at an HOA entrance"', $html);
        $this->assertStringContainsString('640w', $html);
        $this->assertStringContainsString('width="2000" height="1200"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);

        $eager = Blade::render('<x-media :id="$id" :eager="true" />', ['id' => $media->id]);
        $this->assertStringContainsString('fetchpriority="high"', $eager);
    }

    public function test_missing_media_renders_nothing(): void
    {
        $this->assertSame('', trim(Blade::render('<x-media :id="999" />')));
    }

    public function test_pages_using_an_image_are_detected(): void
    {
        $media = Media::factory()->create();
        $other = Media::factory()->create();

        Page::create([
            'title' => 'Lawn', 'slug' => 'lawn-test', 'status' => 'published',
            'blocks' => [['type' => 'before_after', 'data' => ['items' => [
                ['before_media_id' => (string) $media->id, 'after_media_id' => $other->id],
            ]]]],
        ]);

        $this->assertSame(['Lawn'], $media->pagesUsing()->pluck('title')->all());
        $this->assertCount(1, $other->pagesUsing());
        $this->assertCount(0, Media::factory()->create()->pagesUsing());
    }

    public function test_deleting_removes_original_and_variants(): void
    {
        $media = Media::factory()->create()->fresh();
        $paths = [$media->path, ...array_column($media->variants, 'path')];

        $media->delete();

        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_admin_and_designer_can_open_the_media_library(): void
    {
        Media::factory()->create(['alt' => 'Common area turf']);

        foreach ([User::factory()->admin()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->get('/admin/media')->assertOk()->assertSee('Common area turf');
            $this->actingAs($user)->get('/admin/media/create')->assertOk();
        }
    }
}
