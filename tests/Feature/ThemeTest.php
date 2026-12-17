<?php

namespace Tests\Feature;

use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(PageSeeder::class);
    }

    public function test_header_links_every_nav_item_and_the_official_phone(): void
    {
        $response = $this->get('/')->assertOk();

        collect(config('site.nav'))
            ->flatMap(fn (array $item) => $item['children'] ?? [$item])
            ->each(fn (array $link) => $response->assertSee('href="'.$link['url'].'"', escape: false));

        $response
            ->assertSee('href="'.config('site.phone.href').'"', escape: false)
            ->assertSee(config('site.phone.display'));
    }

    public function test_mobile_menu_is_accessible_and_closed_by_default(): void
    {
        $this->get('/')
            ->assertSee('aria-controls="mobile-menu"', escape: false)
            ->assertSee('aria-expanded="false"', escape: false)
            ->assertSee('id="mobile-menu"', escape: false)
            ->assertSee('href="#main"', escape: false);
    }

    public function test_current_page_is_marked_in_the_navigation(): void
    {
        $html = $this->get('/lawn-service')->getContent();

        $this->assertMatchesRegularExpression('/href="\/lawn-service"\s+aria-current="page"/', $html);
        $this->assertDoesNotMatchRegularExpression('/href="\/pest-control"\s+aria-current="page"/', $html);
    }

    public function test_footer_shows_license_hours_and_sms_notice(): void
    {
        $this->get('/')
            ->assertSee(config('site.license'))
            ->assertSee(config('site.sms_notice'))
            ->assertSee(config('site.hours.0.label'));
    }

    public function test_no_third_party_font_or_cdn_requests(): void
    {
        $this->get('/')
            ->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('fonts.bunny.net')
            ->assertDontSee('cdn.tailwindcss.com');
    }

    public function test_styleguide_renders_outside_production(): void
    {
        $html = $this->get('/_styleguide')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_styleguide_is_hidden_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/_styleguide')->assertNotFound();
    }
}
