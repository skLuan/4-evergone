<?php

namespace Tests\Feature;

use App\Filament\Blocks\BlockRegistry;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

/** Secciones con CSS y JS en el sitio, su preview y la revisión al publicar (ADR-0015, ADR-0019). */
class SectionEditorTest extends TestCase
{
    use RefreshDatabase;

    private const CODE = "<style>h2 { color: red }</style>\n<h2>Hello</h2>\n<script>const cards = section.querySelectorAll('h2');</script>";

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /** @param list<array<string, mixed>> $sections */
    private function page(array $sections, string $status = 'published'): Page
    {
        return Page::create([
            'title' => 'Test', 'slug' => 'test', 'status' => $status,
            'blocks' => array_map(fn (array $data): array => ['type' => 'html', 'data' => $data], $sections),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function preview(string $type, array $data): TestResponse
    {
        return $this->postJson('/preview/section', ['type' => $type, 'data' => $data]);
    }

    public function test_the_same_section_twice_does_not_clash(): void
    {
        $this->page([['html' => self::CODE], ['html' => self::CODE]]);

        $html = $this->get('/test')->assertOk()->getContent();

        $this->assertStringContainsString('[data-section="s1"] h2{color: red}', $html);
        $this->assertStringContainsString('[data-section="s2"] h2{color: red}', $html);
        $this->assertSame(2, substr_count($html, '(function (section) {'));
    }

    public function test_a_library_loads_once_and_only_where_it_is_used(): void
    {
        $gsap = '<p>x</p><script>gsap.to(section, { x: 1 });</script>';
        $page = $this->page([['html' => $gsap], ['html' => $gsap]]);

        $this->assertSame(1, substr_count($this->get('/test')->getContent(), 'vendor/gsap.min.js'));

        $page->update(['blocks' => [['type' => 'html', 'data' => ['html' => '<p>x</p>']]]]);
        $this->get('/test')->assertDontSee('gsap');
    }

    public function test_scripts_can_be_turned_off_for_one_section_or_for_the_site(): void
    {
        $this->page([['html' => self::CODE, 'js_off' => true], ['html' => self::CODE]]);

        $this->assertSame(1, substr_count($this->get('/test')->getContent(), 'const cards'));

        config(['sections.js_enabled' => false]);
        $this->get('/test')->assertDontSee('const cards', escape: false)->assertSee('Hello')->assertSee('color: red');
    }

    public function test_code_is_saved_as_it_was_pasted(): void
    {
        $page = $this->page([], 'draft');

        Livewire::actingAs(User::factory()->create())->test(EditPage::class, ['record' => $page->getKey()])
            ->fillForm(['blocks' => ['one' => ['type' => 'html', 'data' => ['html' => self::CODE]]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(self::CODE, $page->fresh()->blocks[0]['data']['html']);
    }

    public function test_page_preview_is_isolated_from_the_panel_session(): void
    {
        $page = $this->page([['html' => self::CODE]], 'draft');

        $policy = $this->actingAs(User::factory()->create())->followingRedirects()
            ->get(route('pages.preview.open', $page))
            ->assertOk()->assertSee('const cards', escape: false)
            ->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('sandbox allow-scripts', $policy);
        $this->assertStringNotContainsString('allow-same-origin', $policy);
    }

    public function test_section_preview_needs_a_session_and_a_known_block(): void
    {
        $this->preview('html', ['html' => 'x'])->assertForbidden();

        $this->actingAs(User::factory()->create());
        $this->preview('../secret', [])->assertUnprocessable();
    }

    public function test_section_preview_shows_unsaved_code_and_explains_what_was_removed(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->preview('html', ['html' => self::CODE.'<h1>Big</h1>'])->assertOk();

        $this->assertStringContainsString('const cards', $response->json('html'));
        $this->assertStringContainsString('<h1>', implode(' ', $response->json('warnings')));
        $this->assertSame(0, Page::count());
    }

    public function test_every_block_can_be_previewed_while_it_is_empty(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (BlockRegistry::types() as $type) {
            $this->assertSame([], $this->preview($type, [])->assertOk()->json('warnings'), $type);
        }
    }

    public function test_incomplete_data_does_not_break_the_editor(): void
    {
        $this->actingAs(User::factory()->create());

        $this->preview('faq', ['items' => 'not a list'])->assertOk();
        $this->preview('hero', ['heading' => ['array']])->assertOk()->assertJsonCount(1, 'warnings');
    }

    public function test_rich_text_preview_accepts_the_editor_document(): void
    {
        $this->actingAs(User::factory()->create());

        $document = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Typed now']]]]];

        $this->assertStringContainsString('Typed now', $this->preview('rich_text', ['body' => $document])->json('html'));
    }

    public function test_the_editor_iframe_never_shares_the_panel_origin(): void
    {
        $page = $this->page([['html' => self::CODE]], 'draft');

        $this->actingAs(User::factory()->create())->get("/admin/pages/{$page->getKey()}/edit")
            ->assertOk()
            ->assertSee('sandbox="allow-scripts"', escape: false)
            ->assertDontSee('sandbox="allow-scripts allow-same-origin', escape: false);
    }

    public function test_preview_fonts_are_embedded_with_their_variables(): void
    {
        if (! is_file(public_path('build/fonts-manifest.json'))) {
            $this->markTestSkipped('Needs npm run build.');
        }

        $css = $this->get('/preview/fonts.css')->assertOk()->getContent();

        $this->assertStringContainsString('data:font/woff2;base64,d09GMg', $css);
        $this->assertStringContainsString('--font-dm-sans:', $css);
        $this->assertStringNotContainsString('/build/', $css);
    }

    public function test_an_admin_must_review_new_scripts_before_publishing(): void
    {
        $page = $this->page([['label' => 'Cards', 'html' => str_replace('const cards', 'fetch("/x"); const cards', self::CODE)]], 'draft');
        $editor = fn () => Livewire::actingAs(User::factory()->admin()->create())->test(EditPage::class, ['record' => $page->getKey()]);

        $editor()->mountAction('publish')->assertMountedActionModalSee(['Cards', 'const cards', 'sends or loads data']);

        $editor()->callAction('publish')->assertHasActionErrors(['reviewed']);
        $this->assertFalse($page->refresh()->isPublished());

        $editor()->callAction('publish', ['reviewed' => true])->assertHasNoActionErrors();
        $this->assertTrue($page->refresh()->isPublished());

        // El mismo script ya está aprobado: cambiar el texto no lo vuelve a pedir.
        $page->saveContent(['title' => 'New title']);
        $editor()->callAction('publish')->assertHasNoActionErrors();
        $this->assertSame('New title', $page->refresh()->title);
    }
}
