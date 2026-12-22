<?php

namespace Tests\Feature;

use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Database\Seeders\RedirectSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Tabla de redirecciones, panel y cambios de slug (WP-05, ADR-0006). */
class RedirectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function redirect(string $from, string $to, int $status = 301): Redirect
    {
        return Redirect::create(['from_path' => $from, 'to_path' => $to, 'status_code' => $status]);
    }

    private function page(string $slug): Page
    {
        return Page::create(['title' => ucfirst($slug), 'slug' => $slug, 'status' => 'published']);
    }

    public function test_every_squarespace_url_lands_on_a_live_page(): void
    {
        $this->seed([PageSeeder::class, RedirectSeeder::class]);

        foreach (RedirectSeeder::REDIRECTS as $from => $to) {
            $this->get($from)->assertStatus(301)->assertRedirect($to);
            $this->get($to)->assertOk();
        }
    }

    public function test_home_redirects_even_without_its_row(): void
    {
        $this->get('/home')->assertStatus(301)->assertRedirect('/');
    }

    public function test_old_urls_match_regardless_of_case_trailing_slash_and_depth(): void
    {
        $redirect = $this->redirect('https://www.4-evergone.com/Blog/Old-Post/?x=1', '/contact', 302);
        $this->assertSame('/blog/old-post', $redirect->from_path);

        $this->get('/blog/old-post')->assertStatus(302)->assertRedirect('/contact');
        $this->get('/Blog/OLD-post/')->assertRedirect('/contact');
        $this->post('/blog/old-post')->assertNotFound();

        $this->assertSame(2, $redirect->refresh()->hits);
    }

    public function test_campaign_parameters_survive_the_redirect(): void
    {
        $this->redirect('/old', '/contact#form');
        $this->redirect('/old-search', 'https://example.com/?a=1');

        $this->get('/old?utm_source=google')->assertRedirect('/contact?utm_source=google#form');
        $this->get('/old-search?b=2')->assertRedirect('https://example.com/?a=1&b=2');
    }

    public function test_panel_and_malformed_urls_are_left_alone(): void
    {
        $this->redirect('/admin', '/contact');

        $this->get('/admin/login')->assertOk();
        $this->assertStringContainsString('/admin/login', $this->get('/admin')->headers->get('Location'));
        $this->get('/%ff%fe')->assertBadRequest();
        $this->get('/'.str_repeat('a', 400))->assertNotFound();
    }

    public function test_changing_a_live_slug_redirects_the_old_url_only_after_publishing(): void
    {
        $page = $this->page('about');
        $this->redirect('/about-old', '/about');

        $page->saveContent(['slug' => 'about-us']);
        $this->get('/about')->assertOk();

        $page->publish();
        $this->get('/about')->assertStatus(301)->assertRedirect('/about-us');
        $this->get('/about-old')->assertRedirect('/about-us');
        $this->get('/about-us')->assertOk();

        // Volver al slug original no deja un ciclo.
        $page->saveContent(['slug' => 'about']);
        $page->publish();
        $this->get('/about')->assertOk();
        $this->get('/about-us')->assertRedirect('/about');
        $this->get('/about-old')->assertRedirect('/about');
    }

    public function test_slug_changed_while_unpublished_still_redirects(): void
    {
        $page = $this->page('about');
        $page->unpublish();
        $page->saveContent(['slug' => 'about-us']);
        $page->publish();

        $this->get('/about')->assertRedirect('/about-us');
    }

    public function test_old_url_taken_by_another_page_is_not_redirected(): void
    {
        $page = $this->page('about');
        $page->unpublish();
        $page->saveContent(['slug' => 'about-us']);
        $this->page('about');
        $page->publish();

        $this->get('/about')->assertOk();
        $this->get('/about-us')->assertOk();
    }

    public function test_publishing_a_page_removes_the_redirect_that_would_hide_it(): void
    {
        $this->redirect('/termites', '/pest-control');
        Page::create(['title' => 'Termites', 'slug' => 'termites'])->publish();

        $this->get('/termites')->assertOk();
    }

    public function test_admin_manages_redirects_and_designer_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $designer = User::factory()->create();

        $this->actingAs($designer)->get('/admin/redirects')->assertForbidden();
        $this->actingAs($admin)->get('/admin/redirects')->assertOk();

        Livewire::actingAs($admin)->test(ManageRedirects::class)
            ->callAction(CreateAction::class, ['from_path' => '/Old-Page/', 'to_path' => '/contact', 'status_code' => 301])
            ->assertHasNoFormErrors();

        $redirect = Redirect::query()->where('from_path', '/old-page')->firstOrFail();

        Livewire::actingAs($admin)->test(ManageRedirects::class)
            ->callAction(TestAction::make(EditAction::class)->table($redirect), ['to_path' => '/about'])
            ->assertHasNoFormErrors();

        $this->assertSame('/about', $redirect->refresh()->to_path);
    }

    /** @return array<string, array{string, string, string}> */
    public static function invalidRedirects(): array
    {
        return [
            'homepage' => ['/', '/contact', 'from_path'],
            'panel' => ['/admin/pages', '/contact', 'from_path'],
            'duplicate' => ['/TAKEN/', '/contact', 'from_path'],
            'live page' => ['/about', '/contact', 'from_path'],
            'to itself' => ['/old', '/old/', 'to_path'],
            'loop through another redirect' => ['/contact', '/taken', 'to_path'],
            'script' => ['/old', 'javascript:alert(1)', 'to_path'],
            'other host without scheme' => ['/old', '//evil.example', 'to_path'],
        ];
    }

    #[DataProvider('invalidRedirects')]
    public function test_panel_rejects_redirects_that_would_break_the_site(string $from, string $to, string $field): void
    {
        $this->page('about');
        $this->redirect('/taken', '/contact');

        Livewire::actingAs(User::factory()->admin()->create())->test(ManageRedirects::class)
            ->callAction(CreateAction::class, ['from_path' => $from, 'to_path' => $to, 'status_code' => 301])
            ->assertHasFormErrors([$field]);

        $this->assertSame(1, Redirect::count());
    }
}
