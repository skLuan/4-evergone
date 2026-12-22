<?php

namespace Tests\Feature;

use App\Enums\PageVersionEvent;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\RelationManagers\VersionsRelationManager;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Borrador → publicado, historial y vista previa (WP-04, ADR-0014). */
class PagePublishingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $designer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $this->designer = User::factory()->create();
    }

    private function livePage(): Page
    {
        return Page::create([
            'title' => 'About', 'slug' => 'about', 'status' => 'published',
            'blocks' => [['type' => 'cta', 'data' => ['heading' => 'Live heading', 'button_label' => 'Call', 'button_url' => '/contact', 'show_phone' => true]]],
        ]);
    }

    private function editor(User $user, Page $page): Testable
    {
        return Livewire::actingAs($user)->test(EditPage::class, ['record' => $page->getKey()]);
    }

    public function test_new_pages_start_as_drafts(): void
    {
        Livewire::actingAs($this->designer)
            ->test(CreatePage::class)
            ->fillForm(['title' => 'New page', 'slug' => 'new-page'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get('/new-page')->assertNotFound();
    }

    public function test_saving_a_live_page_does_not_change_the_site_until_an_admin_publishes(): void
    {
        $page = $this->livePage();

        $this->editor($this->designer, $page)->fillForm(['title' => 'About us'])->call('save')->assertHasNoFormErrors();

        $this->assertTrue($page->refresh()->hasUnpublishedChanges());
        $this->get('/about')->assertOk()->assertSee('About | 4-Evergone')->assertDontSee('About us');

        // El admin abre el editor con el borrador del diseñador ya cargado.
        $this->editor($this->admin, $page)->assertFormSet(['title' => 'About us'])->callAction('publish');

        $this->assertFalse($page->refresh()->hasUnpublishedChanges());
        $this->get('/about')->assertOk()->assertSee('About us');
    }

    public function test_publish_includes_unsaved_edits_and_stops_on_invalid_forms(): void
    {
        $page = Page::create(['title' => 'About', 'slug' => 'about']);

        $this->editor($this->admin, $page)->fillForm(['title' => ''])->callAction('publish');
        $this->assertFalse($page->refresh()->isPublished());

        $this->editor($this->admin, $page)->fillForm(['title' => 'Typed just now'])->callAction('publish');
        $this->assertNotNull($page->refresh()->published_at);
        $this->get('/about')->assertOk()->assertSee('Typed just now');
    }

    public function test_opening_and_saving_seeded_pages_creates_no_changes(): void
    {
        $this->seed(PageSeeder::class);

        foreach (Page::all() as $page) {
            $this->editor($this->admin, $page)->call('save')->assertHasNoFormErrors();

            $this->assertFalse($page->refresh()->hasUnpublishedChanges(), "/{$page->slug} changed just by saving.");
        }
    }

    public function test_discard_and_unpublish(): void
    {
        $page = $this->livePage();
        $page->saveContent(['title' => 'Pending']);

        $this->editor($this->designer, $page)->callAction('discard');
        $this->assertFalse($page->refresh()->hasUnpublishedChanges());
        $this->assertSame('About', $page->title);

        $page->saveContent(['title' => 'Pending again']);
        $this->editor($this->admin, $page)->callAction('unpublish');
        $this->get('/about')->assertNotFound();
        $this->assertSame('Pending again', $page->refresh()->title);
    }

    public function test_every_change_is_versioned_with_its_author(): void
    {
        $page = $this->livePage();

        $this->editor($this->designer, $page)->fillForm(['title' => 'Second'])->call('save');
        $this->editor($this->designer, $page)->call('save'); // sin cambios: no crea versión
        $this->editor($this->admin, $page)->callAction('publish');

        $versions = $page->versions()->oldest('id')->get();
        $this->assertSame(['About', 'Second', 'Second'], $versions->pluck('meta.title')->all());
        $this->assertSame(PageVersionEvent::Published, $versions->last()->event);
        $this->assertTrue($versions[1]->user->is($this->designer));
        $this->assertTrue($versions[2]->user->is($this->admin));
    }

    public function test_pages_older_than_the_history_keep_their_original_content(): void
    {
        $page = $this->livePage();
        DB::table('page_versions')->delete();

        $page->fresh()->saveContent(['title' => 'First edit']);

        $this->assertSame(['About', 'First edit'], $page->versions()->oldest('id')->get()->pluck('meta.title')->all());
        $this->assertSame(PageVersionEvent::Baseline, $page->versions()->oldest('id')->first()->event);
    }

    public function test_restoring_a_version_brings_back_all_its_content(): void
    {
        $page = $this->livePage();
        $original = $page->versions()->first();
        $before = $page->fresh()->workingContent();

        $page->saveContent(['title' => 'Broken', 'blocks' => [], 'meta_description' => 'Wrong', 'noindex' => true]);
        $page->publish();

        Livewire::actingAs($this->designer)
            ->test(VersionsRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditPage::class])
            ->assertCanSeeTableRecords($page->versions)
            ->callAction(TestAction::make('restore')->table($original));

        $this->assertEquals($before, $page->refresh()->workingContent());
        $this->assertSame('Broken', $page->title, 'The live page must not change until it is published.');

        $page->publish();
        $this->get('/about')->assertSee('Live heading');
    }

    public function test_restore_keeps_the_current_slug_if_another_page_took_the_old_one(): void
    {
        $page = Page::create(['title' => 'About', 'slug' => 'about']);
        $old = $page->versions()->first();
        $page->saveContent(['slug' => 'about-us']);
        Page::create(['title' => 'Other', 'slug' => 'about']);

        $page->restoreVersion($old);

        $this->assertSame('about-us', $page->refresh()->slug);
    }

    public function test_preview_shows_the_draft_and_expires(): void
    {
        $page = $this->livePage();
        $page->saveContent(['title' => 'Draft title']);

        $url = $this->actingAs($this->designer)->get(route('pages.preview.open', $page))->assertRedirect()->headers->get('Location');
        auth()->logout();

        $this->get($url)
            ->assertOk()
            ->assertSee('Draft title')
            ->assertSee('noindex')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertSame('About', $page->refresh()->title);

        $this->get("/preview/pages/{$page->getKey()}")->assertForbidden();
        $other = Page::create(['title' => 'Other', 'slug' => 'other']);
        $this->get(str_replace("/pages/{$page->getKey()}", "/pages/{$other->getKey()}", $url))->assertForbidden();

        $this->travel(31)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_preview_links_need_a_session_and_can_show_an_old_version(): void
    {
        $page = $this->livePage();
        $first = $page->versions()->first();
        $page->saveContent(['title' => 'Newer']);
        $foreign = Page::create(['title' => 'Other', 'slug' => 'other'])->versions()->first();

        $this->get(route('pages.preview.open', $page))->assertForbidden();

        $this->actingAs($this->designer)->followingRedirects()
            ->get(route('pages.preview.open', ['page' => $page, 'version' => $first]))
            ->assertOk()->assertDontSee('Newer');
        $this->followingRedirects()->get(route('pages.preview.open', ['page' => $page, 'version' => $foreign]))->assertNotFound();
    }

    public function test_images_in_pending_drafts_count_as_in_use(): void
    {
        Storage::fake('public');
        $media = Media::factory()->create();
        $page = $this->livePage();
        $page->saveContent(['blocks' => [['type' => 'hero', 'data' => ['heading' => 'New', 'media_id' => $media->id]]]]);

        $this->assertTrue($media->pagesUsing()->contains($page));
    }

    public function test_button_urls_reject_scripts(): void
    {
        $cases = [
            'javascript:alert(1)' => false,
            '//evil.example' => false,
            '/contact' => true,
            'tel:+19545147295' => true,
            'https://example.com/a?b=1' => true,
        ];

        foreach ($cases as $url => $isValid) {
            $page = Page::create(['title' => 'Before', 'slug' => 'page-'.md5($url), 'blocks' => [
                ['type' => 'cta', 'data' => ['heading' => 'Hi', 'button_url' => $url]],
            ]]);

            $this->editor($this->designer, $page)->fillForm(['title' => 'After'])->call('save');

            $this->assertSame($isValid ? 'After' : 'Before', $page->refresh()->title, $url);
        }
    }

    public function test_rich_text_drops_inline_styles(): void
    {
        $page = Page::create(['title' => 'Legal', 'slug' => 'legal', 'status' => 'published', 'blocks' => [
            ['type' => 'rich_text', 'data' => ['body' => '<p style="position:fixed">Terms <strong>apply</strong></p>']],
        ]]);

        $this->get($page->path())->assertSee('<strong>apply</strong>', escape: false)->assertDontSee('position:fixed');
    }
}
