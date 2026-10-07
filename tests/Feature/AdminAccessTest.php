<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    #[TestWith(['/admin'])]
    #[TestWith(['/admin/courses'])]
    #[TestWith(['/admin/inquiries'])]
    #[TestWith(['/admin/intakes'])]
    #[TestWith(['/admin/applications'])]
    #[TestWith(['/admin/content'])]
    #[TestWith(['/admin/staff'])]
    public function test_guests_are_redirected_to_staff_login(string $path): void
    {
        $this->get($path)->assertRedirectToRoute('admin.login');
    }

    public function test_active_staff_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->staff()->create();

        $this->post('/admin/login', ['email' => strtoupper($user->email), 'password' => 'password'])->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/admin/logout')->assertRedirectToRoute('admin.login');
        $this->assertGuest();
    }

    #[TestWith([null, false])]
    #[TestWith(['owner', false])]
    #[TestWith(['unknown-role', true])]
    public function test_non_staff_and_disabled_accounts_cannot_sign_in(?string $role, bool $active): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => $active]);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = User::factory()->staff()->create();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors(['email' => 'These credentials do not match an active staff account.']);
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'nobody@example.test', 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => 'nobody@example.test', 'password' => 'wrong'])->assertTooManyRequests();
    }

    #[TestWith(['owner', true, true, true, true])]
    #[TestWith(['admissions', false, true, false, false])]
    #[TestWith(['editor', true, false, true, false])]
    public function test_role_permissions_are_explicit(string $role, bool $courses, bool $admissions, bool $content, bool $staff): void
    {
        $user = User::factory()->staff($role)->create();

        $this->assertSame($courses, Gate::forUser($user)->allows('manage-courses'));
        $this->assertSame($admissions, Gate::forUser($user)->allows('manage-admissions'));
        $this->assertSame($content, Gate::forUser($user)->allows('manage-content'));
        $this->assertSame($staff, Gate::forUser($user)->allows('manage-staff'));
    }

    #[TestWith(['editor', '/admin/inquiries'])]
    #[TestWith(['editor', '/admin/applications'])]
    #[TestWith(['editor', '/admin/staff'])]
    #[TestWith(['admissions', '/admin/courses'])]
    #[TestWith(['admissions', '/admin/content'])]
    public function test_routes_enforce_role_permissions(string $role, string $path): void
    {
        $user = User::factory()->staff($role)->create();

        $this->actingAs($user)->get($path)->assertForbidden();
    }

    public function test_disabled_staff_lose_access_even_with_a_session(): void
    {
        $user = User::factory()->staff()->create(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_admin_responses_are_private_and_not_indexable(): void
    {
        $user = User::factory()->staff()->create();

        $response = $this->actingAs($user)->get('/admin');
        $response->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_an_owner_cannot_remove_their_own_owner_access(): void
    {
        $user = User::factory()->staff()->create();

        $this->actingAs($user)->patch('/admin/staff/'.$user->id, ['role' => 'editor', 'is_active' => 0])->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'owner', 'is_active' => true]);
    }

    public function test_owner_can_create_staff_without_trusting_injected_access_fields(): void
    {
        $owner = User::factory()->staff()->create();

        $this->actingAs($owner)->post('/admin/staff', ['name' => 'New Editor', 'email' => 'EDITOR@example.test', 'role' => 'editor', 'password' => 'InitialPassword123', 'password_confirmation' => 'InitialPassword123', 'is_active' => false])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'editor@example.test', 'role' => 'editor', 'is_active' => true]);
        $this->assertTrue(Hash::check('InitialPassword123', User::where('email', 'editor@example.test')->first()->password));
    }

    public function test_password_changes_require_the_current_password(): void
    {
        $user = User::factory()->staff()->create();

        $this->actingAs($user)->put('/admin/account', ['current_password' => 'wrong', 'password' => 'NewPassword12345', 'password_confirmation' => 'NewPassword12345'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_local_owner_setup_creates_a_private_credential_file(): void
    {
        Storage::fake('local');
        config(['college.demo' => true]);

        $this->artisan('college:create-owner', ['--email' => 'owner@example.test', '--name' => 'Owner', '--generate-password' => true])->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'owner@example.test', 'role' => 'owner', 'is_active' => true]);
        Storage::disk('local')->assertExists('initial-owner-credentials.txt');
        $this->assertSame(0600, fileperms(Storage::disk('local')->path('initial-owner-credentials.txt')) & 0777);
    }

    public function test_owner_setup_cannot_bypass_an_existing_owner(): void
    {
        User::factory()->staff()->create();

        $this->artisan('college:create-owner', ['--email' => 'other@example.test', '--name' => 'Other', '--generate-password' => true])->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }
}
