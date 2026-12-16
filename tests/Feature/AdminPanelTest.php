<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_open_the_pages_list_and_editor(): void
    {
        $this->seed(PageSeeder::class);
        $admin = User::factory()->admin()->create();
        $home = Page::query()->where('slug', Page::HOME_SLUG)->firstOrFail();

        $this->actingAs($admin)->get('/admin/pages')->assertOk()->assertSee('Home');
        $this->actingAs($admin)->get("/admin/pages/{$home->getKey()}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/pages/create')->assertOk();
    }

    public function test_designers_can_access_the_panel(): void
    {
        $designer = User::factory()->create();

        $this->actingAs($designer)->get('/admin')->assertOk();
    }
}
