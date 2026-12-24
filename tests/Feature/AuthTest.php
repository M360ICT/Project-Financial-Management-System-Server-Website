<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_unified_login_page_renders_auth_login_component(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_both_admin_and_accountant_authenticate_through_unified_login_and_regenerate_session(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin.login@pfms.test',
            'password' => Hash::make('Password@123'),
        ]);

        $accountant = User::factory()->accountant()->create([
            'email' => 'accountant.login@pfms.test',
            'password' => Hash::make('Password@123'),
        ]);

        $this->get('/login');
        $initialSessionId = session()->getId();

        $adminResponse = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Password@123',
        ]);

        $adminResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($initialSessionId, session()->getId());
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'auth.login',
        ]);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $accountantResponse = $this->post('/login', [
            'email' => $accountant->email,
            'password' => 'Password@123',
        ]);

        $accountantResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($accountant);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $accountant->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_inactive_account_cannot_log_in_and_records_audit_log(): void
    {
        $inactive = User::factory()->accountant()->inactive()->create([
            'email' => 'blocked@pfms.test',
            'password' => Hash::make('Password@123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $inactive->email,
            'password' => 'Password@123',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $inactive->id,
            'action' => 'auth.login_blocked_inactive',
        ]);
    }

    public function test_mid_session_deactivation_blocks_json_and_browser_requests(): void
    {
        $accountant = User::factory()->accountant()->create(['is_active' => true]);

        $this->actingAs($accountant);
        $accountant->update(['is_active' => false]);

        $jsonResponse = $this->getJson('/dashboard');
        $jsonResponse->assertStatus(403)
            ->assertJson(['message' => 'Your account has been deactivated.']);
        $this->assertGuest();

        $accountant2 = User::factory()->accountant()->create(['is_active' => true]);
        $this->actingAs($accountant2);
        $accountant2->update(['is_active' => false]);

        $browserResponse = $this->get('/dashboard');
        $browserResponse->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_logs_audit_event_invalidates_session_and_regenerates_csrf_token(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->get('/dashboard')->assertStatus(200);
        $sessionIdBeforeLogout = session()->getId();
        $csrfBeforeLogout = session()->token();

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());
        $this->assertNotSame($csrfBeforeLogout, session()->token());
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'auth.logout',
        ]);
    }

    public function test_csrf_protection_rejects_state_changing_requests_without_token_and_accepts_valid_token(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'csrf.admin@pfms.test',
            'password' => Hash::make('Password@123'),
        ]);

        $originalEnv = $this->app['env'];

        try {
            // Re-enable CSRF middleware and temporarily disable runningUnitTests() bypass
            // so ValidateCsrfToken genuinely enforces token verification.
            $this->withMiddleware([ValidateCsrfToken::class]);
            $this->app['env'] = 'local';

            // 1. POST /login without CSRF token -> HTTP 419
            $this->post('/login', [
                'email' => $admin->email,
                'password' => 'Password@123',
            ])->assertStatus(419);

            $this->assertGuest();

            // 2. POST /login with valid session CSRF token -> succeeds (302 -> /dashboard)
            $this->get('/login')->assertStatus(200);
            $validToken = session()->token();

            $this->post('/login', [
                '_token' => $validToken,
                'email' => $admin->email,
                'password' => 'Password@123',
            ])->assertRedirect('/dashboard');

            $this->assertAuthenticatedAs($admin);

            // 3. Authenticated state-changing route POST /projects without CSRF token -> HTTP 419
            $this->post('/projects', [
                'code' => 'PRJ-CSRF-999',
                'name' => 'CSRF Blocked Project',
                'allocated_budget' => '1000.00',
            ])->assertStatus(419);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
