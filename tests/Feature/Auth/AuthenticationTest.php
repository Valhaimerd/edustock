<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\AuditLog;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\Setting;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_remember_me_sets_laravel_recaller_cookie(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'Password123!',
            'remember' => '1',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
        $response->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_suspended_user_login_is_denied_and_logged(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_SUSPENDED]);

        $this->from('/login')->post('/login', [
            'login' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'status' => 'failed',
            'reason' => 'account_not_active',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'login_failed',
        ]);
        $this->assertSame(AuditLog::SEVERITY_WARNING, AuditLog::where('action', 'login_failed')->latest()->first()->severity);
        $this->assertSame('account_not_active', LoginLog::latest()->first()->reason);
    }

    public function test_global_mfa_setting_requires_otp_for_non_admins_and_disabled_setting_respects_user_flag(): void
    {
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
        $borrowerRole = Role::where('code', Role::BORROWER)->firstOrFail();
        $user = User::factory()->create(['mfa_enabled' => false]);
        $user->roles()->attach($borrowerRole);

        Setting::updateOrCreate(['group' => 'security', 'key' => 'mfa_enforced'], ['value' => 'true']);

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('mfa.verify'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->mfa_code_hash);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mfa_sent']);

        Auth::logout();
        $this->app['session']->flush();
        $user->forceFill(['mfa_code_hash' => null, 'mfa_expires_at' => null])->save();
        Setting::where('group', 'security')->where('key', 'mfa_enforced')->update(['value' => 'false']);

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertTrue(session('mfa_verified'));
    }
}
