<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Page;
use App\Support\StructuredData;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Head, JSON-LD, sitemap, robots, analítica y caché (WP-05, ADR-0006). */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['app.url' => 'https://www.4-evergone.com']);
    }

    private function inProduction(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
    }

    /** @return array<string, array<string, mixed>> Nodos del @graph por tipo */
    private function graph(string $url): array
    {
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $this->get($url)->assertOk()->getContent(), $match);

        $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $data['@context']);

        return collect($data['@graph'])->keyBy(fn (array $node): string => ((array) $node['@type'])[0])->all();
    }

    public function test_every_seeded_page_has_a_unique_title_and_a_description(): void
    {
        $this->seed(PageSeeder::class);
        $titles = [];

        foreach (Page::all() as $page) {
            $html = $this->get($page->path())->assertOk()->getContent();

            $this->assertSame(1, preg_match('~<title>(.+?)</title>~', $html, $title), $page->slug);
            $this->assertSame(1, preg_match_all('~<meta name="description" content="[^"]{50,}">~', $html), $page->slug);
            $titles[] = $title[1];
        }

        $this->assertCount(10, $titles);
        $this->assertSame($titles, array_unique($titles));
    }

    public function test_canonical_and_social_tags_use_the_site_domain(): void
    {
        Storage::fake('public');
        $media = Media::factory()->create();
        Page::create(['title' => 'About "us"', 'slug' => 'about', 'status' => 'published', 'blocks' => [
            ['type' => 'hero', 'data' => ['heading' => 'Hi', 'subheading' => 'A subheading for the hero.', 'media_id' => $media->id]],
        ]]);

        $this->get('http://other-host.test/about')
            ->assertSee('<link rel="canonical" href="https://www.4-evergone.com/about">', false)
            ->assertSee('<meta property="og:url" content="https://www.4-evergone.com/about">', false)
            ->assertSee('<meta property="og:title" content="About &quot;us&quot; | 4-Evergone">', false)
            ->assertSee('<meta property="og:description" content="A subheading for the hero.">', false)
            ->assertSee('<meta property="og:image" content="https://www.4-evergone.com'.$media->url().'">', false)
            ->assertSee('content="summary_large_image"', false);
    }

    public function test_structured_data_describes_the_business_and_the_page(): void
    {
        $this->seed(PageSeeder::class);

        $home = $this->graph('/');
        $this->assertSame('+19545147295', $home['LocalBusiness']['telephone']);
        $this->assertSame('JB358897', $home['LocalBusiness']['identifier']['value']);
        $this->assertSame('Monday', $home['LocalBusiness']['openingHoursSpecification'][0]['dayOfWeek'][0]);
        $this->assertArrayNotHasKey('BreadcrumbList', $home);
        $this->assertArrayNotHasKey('Service', $home);

        $service = $this->graph('/lawn-service');
        $this->assertSame('Lawn Service', $service['Service']['name']);
        $this->assertSame($service['LocalBusiness']['@id'], $service['Service']['provider']['@id']);
        $this->assertSame('https://www.4-evergone.com/lawn-service', $service['BreadcrumbList']['itemListElement'][1]['item']);

        $this->assertArrayHasKey('AboutPage', $this->graph('/about'));
    }

    public function test_faq_blocks_become_one_faq_page_and_cannot_break_out_of_the_script(): void
    {
        $faq = fn (array ...$items): array => ['type' => 'faq', 'data' => ['heading' => 'FAQ', 'items' => $items]];
        $page = Page::create(['title' => 'FAQ', 'slug' => 'faq', 'status' => 'published', 'blocks' => [
            $faq(['question' => 'Safe?', 'answer' => '</script><script>alert(1)</script>'], ['question' => 'Empty?', 'answer' => '']),
            $faq(['question' => 'Licensed?', 'answer' => 'Yes.']),
        ]]);

        $this->assertStringNotContainsString('<', StructuredData::toJson($page));

        $questions = $this->graph('/faq')['FAQPage']['mainEntity'];
        $this->assertSame(['Safe?', 'Licensed?'], array_column($questions, 'name'));
    }

    public function test_sitemap_lists_only_indexable_published_pages(): void
    {
        $this->seed(PageSeeder::class);
        Page::create(['title' => 'Draft', 'slug' => 'a-draft']);
        Page::create(['title' => 'Copy', 'slug' => 'a-copy', 'status' => 'published', 'canonical_url' => 'https://www.4-evergone.com/about']);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        preg_match_all('~<loc>(.+?)</loc>~', $response->getContent(), $matches);
        $urls = $matches[1];
        $this->assertNotFalse(simplexml_load_string($response->getContent()));

        $this->assertCount(8, $urls);
        $this->assertContains('https://www.4-evergone.com/', $urls);
        $this->assertContains('https://www.4-evergone.com/pest-control', $urls);
        $this->assertNotContains('https://www.4-evergone.com/privacy-policy', $urls);
    }

    public function test_sitemap_date_is_the_last_publication_not_the_last_draft(): void
    {
        $this->travelTo('2027-01-10 12:00:00');
        $page = Page::create(['title' => 'About', 'slug' => 'about', 'status' => 'published']);

        $this->travelTo('2027-01-20 12:00:00');
        $page->saveContent(['title' => 'About us']);
        $this->get('/sitemap.xml')->assertSee('<lastmod>2027-01-10', false);

        $page->publish();
        $this->get('/sitemap.xml')->assertSee('<lastmod>2027-01-20', false);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'staging');
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('/robots.txt')->assertOk()->getContent());

        $this->inProduction();
        $this->get('/robots.txt')
            ->assertSee("Disallow: /admin\n", false)
            ->assertDontSee("Disallow: /\n", false)
            ->assertSee('Sitemap: https://www.4-evergone.com/sitemap.xml');

        // Un archivo en public/ taparía la ruta en el servidor.
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    public function test_analytics_loads_only_in_production_and_never_twice(): void
    {
        config(['site.page_cache' => false, 'site.analytics' => ['ga4' => 'G-TEST', 'gtm' => null]]);
        $page = Page::create(['title' => 'About', 'slug' => 'about', 'status' => 'published']);

        $this->get('/about')->assertDontSee('googletagmanager');

        $this->inProduction();
        $this->get('/about')->assertSee('gtag/js?id=G-TEST', false)->assertDontSee('noindex');

        config(['site.analytics.gtm' => 'GTM-TEST']);
        $this->get('/about')->assertSee('GTM-TEST')->assertDontSee('G-TEST');

        $this->view('pages.show', ['page' => $page->previewCopy()])->assertDontSee('googletagmanager');
    }

    public function test_cached_pages_skip_the_pages_table_until_something_changes(): void
    {
        Storage::fake('public');
        $media = Media::factory()->create(['alt' => 'Old alt']);
        $page = Page::create(['title' => 'About', 'slug' => 'about', 'status' => 'published', 'blocks' => [
            ['type' => 'hero', 'data' => ['heading' => 'Hi', 'media_id' => $media->id]],
        ]]);

        $this->get('/about')->assertSee('Old alt');

        DB::enableQueryLog();
        $this->get('/about')->assertSee('Old alt');
        $this->assertStringNotContainsString('"pages"', collect(DB::getQueryLog())->pluck('query')->implode("\n"));

        $media->update(['alt' => 'New alt']);
        $this->get('/about')->assertSee('New alt');

        $page->unpublish();
        $this->get('/about')->assertNotFound();

        $page->publish();
        $this->get('/about')->assertOk();

        $page->delete();
        $this->get('/about')->assertNotFound();
    }

    public function test_hidden_fields_of_an_html_hero_are_not_used_for_seo(): void
    {
        $hero = ['heading' => 'Old', 'subheading' => 'Old text'];
        $page = new Page(['title' => 'T', 'slug' => 't', 'blocks' => [['type' => 'hero', 'data' => $hero]]]);
        $this->assertSame('Old text', $page->metaDescription());

        $page->blocks = [['type' => 'hero', 'data' => [...$hero, 'format' => 'html', 'html' => '<h1>New</h1>']]];
        $this->assertNull($page->metaDescription());
    }
}
