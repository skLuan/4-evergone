<?php

namespace Tests\Feature;

use App\Filament\Blocks\BlockRegistry;
use App\Filament\Blocks\VideoBlock;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Cada bloque del registro se renderiza con datos de ejemplo (AGENTS.md regla 7). */
class BlocksTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos de ejemplo por tipo y un texto que debe aparecer en el HTML.
     * Un bloque nuevo sin muestra aquí hace fallar test_every_registered_block_has_a_sample.
     *
     * @return array<string, array{data: array<string, mixed>, expect: string}>
     */
    private function samples(int $mediaId): array
    {
        return [
            'hero' => ['data' => ['heading' => 'Proof for the board', 'cta_label' => 'Request', 'media_id' => $mediaId], 'expect' => 'Proof for the board'],
            'html' => ['data' => ['html' => '<p class="fe-lead">Designer section</p>'], 'expect' => 'Designer section'],
            'rich_text' => ['data' => ['heading' => 'Policy', 'body' => '<p>Legal text</p>'], 'expect' => 'Legal text'],
            'stats' => ['data' => ['items' => [['value' => '15+', 'label' => 'Years'], ['value' => '200+', 'label' => 'Properties']]], 'expect' => '200+'],
            'feature_grid' => ['data' => ['heading' => 'Who we serve', 'columns' => 3, 'items' => [['title' => 'HOA boards', 'body' => 'Reports', 'bullets' => ['Photos'], 'link_label' => 'HOA', 'link_url' => '/hoas-and-community']]], 'expect' => 'HOA boards'],
            'steps' => ['data' => ['heading' => 'How it works', 'items' => [['title' => 'Walk the property'], ['title' => 'Written plan']]], 'expect' => 'Walk the property'],
            'comparison' => ['data' => ['heading' => 'A program repeats', 'left_title' => 'Typical', 'left_items' => ['Same visit'], 'right_title' => '4-Evergone', 'right_items' => ['Soil test']], 'expect' => 'Soil test'],
            'case_study' => ['data' => ['heading' => 'Regent Square', 'property' => 'Regent Square HOA', 'media_id' => $mediaId, 'milestones' => [['label' => 'Day 1', 'title' => 'Assessment'], ['label' => 'Month 18', 'title' => 'Full turf']]], 'expect' => 'Month 18'],
            'before_after' => ['data' => ['heading' => 'Transformations', 'items' => [['before_media_id' => $mediaId, 'after_media_id' => $mediaId, 'caption' => 'Four months apart']]], 'expect' => 'Four months apart'],
            'testimonials' => ['data' => ['items' => [['quote' => 'They send photos every visit.', 'name' => 'Jane Doe', 'role' => 'CAM']]], 'expect' => 'They send photos every visit.'],
            'faq' => ['data' => ['heading' => 'FAQ', 'items' => [['question' => 'Do you report to the board?', 'answer' => 'Yes.']]], 'expect' => 'Do you report to the board?'],
            'service_area' => ['data' => ['heading' => 'Where we work', 'cities' => ['West Palm Beach', 'Wellington']], 'expect' => 'Wellington'],
            'video' => ['data' => ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Lawn walkthrough'], 'expect' => 'youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'cta' => ['data' => ['heading' => 'Ready for an assessment?', 'button_label' => 'Request', 'button_url' => '/contact'], 'expect' => 'Ready for an assessment?'],
        ];
    }

    public function test_every_registered_block_has_a_sample_and_a_view(): void
    {
        $missing = array_diff(BlockRegistry::types(), array_keys($this->samples(1)));

        $this->assertSame([], array_values($missing), 'Add a sample to BlocksTest for: '.implode(', ', $missing));

        foreach (BlockRegistry::types() as $type) {
            $this->assertTrue(view()->exists("blocks.{$type}"), "Missing view blocks.{$type}");
        }
    }

    public function test_each_block_renders_and_only_hero_emits_h1(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $mediaId = Media::factory()->create()->id;

        foreach ($this->samples($mediaId) as $type => $sample) {
            $page = Page::create([
                'title' => "Block {$type}", 'slug' => 'block-'.str_replace('_', '-', $type), 'status' => 'published',
                'blocks' => [['type' => $type, 'data' => $sample['data']]],
            ]);

            $html = $this->get($page->path())->assertOk()->getContent();

            $this->assertStringContainsString($sample['expect'], $html, "Block {$type} did not render its content.");
            // Sin hero, la vista pone el <h1> con el título; con hero, lo pone el bloque. Siempre uno.
            $this->assertSame(1, substr_count($html, '<h1'), "Block {$type} must not add another <h1>.");
        }
    }

    public function test_page_with_every_block_renders_once_in_order(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $mediaId = Media::factory()->create()->id;
        $samples = $this->samples($mediaId);

        $page = Page::create([
            'title' => 'All blocks', 'slug' => 'all-blocks', 'status' => 'published',
            'blocks' => collect($samples)->map(fn ($sample, $type) => ['type' => $type, 'data' => $sample['data']])->values()->all(),
        ]);

        $this->get($page->path())->assertOk()->assertSeeInOrder(array_column($samples, 'expect'), escape: false);
    }

    public function test_video_embed_urls(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoBlock::embedUrl('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertSame('https://player.vimeo.com/video/76979871?dnt=1', VideoBlock::embedUrl('https://vimeo.com/76979871'));
        $this->assertNull(VideoBlock::embedUrl('https://evil.example/watch?v=dQw4w9WgXcQ'));
    }

    public function test_page_editor_opens_with_every_block_available(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/pages/create')
            ->assertOk()
            ->assertSee('Before / after')
            ->assertSee('Case study (timeline)');
    }
}
