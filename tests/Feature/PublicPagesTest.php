<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(PageSeeder::class);
    }

    /** @return array<string, array{string}> */
    public static function productionUrls(): array
    {
        return collect([
            '/', '/hoas-and-community', '/lawn-service', '/fertilization', '/pest-control',
            '/about', '/contact', '/join-team', '/privacy-policy', '/terms-conditions',
        ])->mapWithKeys(fn (string $url) => [$url => [$url]])->all();
    }

    #[DataProvider('productionUrls')]
    public function test_every_production_url_renders(string $url): void
    {
        $this->get($url)
            ->assertOk()
            ->assertSee('tel:+19545147295', escape: false);
    }

    #[DataProvider('productionUrls')]
    public function test_every_page_has_exactly_one_h1(string $url): void
    {
        $html = $this->get($url)->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), "{$url} must have exactly one <h1>.");
    }

    public function test_titles_never_repeat_the_brand(): void
    {
        Page::all()->each(function (Page $page): void {
            $this->assertLessThanOrEqual(
                1,
                substr_count($page->documentTitle(), '4-Evergone'),
                "Title of /{$page->slug} repeats the brand.",
            );
        });
    }

    public function test_home_slug_redirects_to_root(): void
    {
        $this->get('/home')->assertRedirect('/')->assertStatus(301);
    }

    public function test_draft_pages_are_not_public(): void
    {
        Page::query()->where('slug', 'about')->update(['status' => PageStatus::Draft]);

        $this->get('/about')->assertNotFound();
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->get('/does-not-exist')->assertNotFound();
    }

    public function test_no_placeholder_text_is_seeded(): void
    {
        $this->get('/')->assertDontSee('xx-xx%');
    }
}
