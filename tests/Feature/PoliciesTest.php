<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use App\Notifications\UserInvitation;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Qué puede hacer cada rol (WP-04, ADR-0003). */
class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $designer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->designer = User::factory()->create();
    }

    public function test_page_permissions_by_role(): void
    {
        $page = Page::create(['title' => 'About', 'slug' => 'about']);

        foreach (['view', 'update', 'publish', 'delete'] as $ability) {
            $this->assertTrue($this->admin->can($ability, $page), "admin {$ability}");
        }

        $this->assertTrue($this->designer->can('create', Page::class));
        $this->assertTrue($this->designer->can('update', $page));
        $this->assertFalse($this->designer->can('publish', $page));
        $this->assertFalse($this->designer->can('delete', $page));
        $this->assertFalse($this->designer->can('deleteAny', Page::class));
    }

    public function test_designer_cannot_publish_unpublish_or_delete_from_the_editor(): void
    {
        $page = Page::create(['title' => 'About', 'slug' => 'about', 'status' => 'published']);

        Livewire::actingAs($this->designer)
            ->test(EditPage::class, ['record' => $page->getKey()])
            ->assertActionVisible('preview')
            ->assertActionHidden('publish')
            ->assertActionHidden('unpublish')
            ->assertActionHidden(DeleteAction::class);

        Livewire::actingAs($this->designer)
            ->test(ListPages::class)
            ->assertActionHidden(TestAction::make('delete')->table()->bulk());
    }

    public function test_forged_status_is_ignored(): void
    {
        $page = Page::create(['title' => 'About', 'slug' => 'about']);

        Livewire::actingAs($this->designer)
            ->test(EditPage::class, ['record' => $page->getKey()])
            ->set('data.status', 'published')
            ->call('save');

        $this->assertFalse($page->refresh()->isPublished());
        $this->withoutVite()->get('/about')->assertNotFound();
    }

    public function test_designer_cannot_reach_users(): void
    {
        $this->actingAs($this->designer)->get('/admin/users')->assertForbidden();
        $this->actingAs($this->designer)->get('/admin/users/create')->assertForbidden();
        $this->actingAs($this->designer)->get("/admin/users/{$this->admin->getKey()}/edit")->assertForbidden();
        $this->actingAs($this->designer)->get('/admin')->assertDontSee('/admin/users');
    }

    public function test_designer_cannot_delete_or_replace_images(): void
    {
        Storage::fake('public');
        $media = Media::factory()->create();

        Livewire::actingAs($this->designer)
            ->test(ListMedia::class)
            ->assertActionHidden(TestAction::make('delete')->table($media));

        Livewire::actingAs($this->designer)
            ->test(EditMedia::class, ['record' => $media->getKey()])
            ->assertFormFieldDisabled('path')
            ->fillForm(['alt' => 'Freshly edged turf'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Freshly edged turf', $media->refresh()->alt);
        $this->assertSame('lawn.png', $media->filename);
        Storage::disk('public')->assertExists($media->path);

        Livewire::actingAs($this->admin)
            ->test(EditMedia::class, ['record' => $media->getKey()])
            ->assertFormFieldEnabled('path')
            ->fillForm(['alt' => 'Edited by admin'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Edited by admin', $media->refresh()->alt);
    }

    public function test_admin_invites_a_designer_by_email(): void
    {
        Notification::fake();

        Livewire::actingAs($this->admin)
            ->test(CreateUser::class)
            ->fillForm(['name' => 'Dana', 'email' => 'dana@example.com'])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'dana@example.com')->firstOrFail();
        $this->assertSame(UserRole::Designer, $user->role);

        Notification::assertSentTo($user, UserInvitation::class, function (UserInvitation $invitation): bool {
            auth()->logout();

            return $this->get($invitation->url)->assertOk()->isOk();
        });
    }

    public function test_user_is_kept_when_the_invitation_email_fails(): void
    {
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP down'));

        Livewire::actingAs($this->admin)
            ->test(CreateUser::class)
            ->fillForm(['name' => 'Dana', 'email' => 'dana@example.com'])
            ->call('create')
            ->assertNotified('The invitation email was not sent');

        $this->assertDatabaseHas('users', ['email' => 'dana@example.com']);
    }

    public function test_setting_a_password_sends_no_invitation(): void
    {
        Notification::fake();

        Livewire::actingAs($this->admin)
            ->test(CreateUser::class)
            ->fillForm(['name' => 'Dana', 'email' => 'dana@example.com', 'password' => 'a-long-test-password'])
            ->call('create')
            ->assertHasNoFormErrors();

        Notification::assertNothingSent();
        $this->assertTrue(auth()->validate(['email' => 'dana@example.com', 'password' => 'a-long-test-password']));
    }

    public function test_admin_cannot_demote_or_delete_themselves(): void
    {
        Livewire::actingAs($this->admin)
            ->test(EditUser::class, ['record' => $this->admin->getKey()])
            ->assertFormFieldDisabled('role')
            ->assertActionHidden(DeleteAction::class)
            ->set('data.role', 'designer')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($this->admin->refresh()->isAdmin());
        $this->assertTrue(auth()->validate(['email' => $this->admin->email, 'password' => 'password']), 'An empty password keeps the current one.');
    }
}
