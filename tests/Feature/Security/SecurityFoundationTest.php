<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_username(): void
    {
        $user = User::factory()->create(['username' => 'sampleuser']);

        $response = $this->post('/login', [
            'login' => 'sampleuser',
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_admin_login_requires_mfa(): void
    {
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['mfa_enabled' => true]);
        $admin->roles()->attach(Role::where('code', Role::ADMIN)->first());

        $response = $this->post('/login', [
            'login' => $admin->email,
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('mfa.verify'));
        $this->assertNotNull($admin->fresh()->mfa_code_hash);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mfa_sent']);
    }

    public function test_repeated_failed_login_triggers_captcha_and_admin_notification(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', Role::ADMIN)->first());
        $user = User::factory()->create(['email' => 'target@example.test']);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post('/login', [
                'login' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $this->assertGuest();
        $this->assertTrue($user->fresh()->captcha_required_until->isFuture());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'security',
        ]);
        $this->assertGreaterThanOrEqual(1, Notification::count());
    }

    public function test_repeated_failed_login_locks_account(): void
    {
        $this->seed(RolePermissionSeeder::class);
        User::factory()->create()->roles()->attach(Role::where('code', Role::ADMIN)->first());
        $user = User::factory()->create(['email' => 'locked@example.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $payload = [
                'login' => $user->email,
                'password' => 'wrong-password',
            ];

            if ($attempt >= 3) {
                $payload['captcha_answer'] = '0';
            }

            $this->post('/login', $payload);
        }

        $this->assertSame(User::STATUS_LOCKED, $user->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_locked']);
    }

    public function test_non_admin_is_denied_admin_users_and_denial_is_audited(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $borrower = User::factory()->create();
        $borrower->roles()->attach(Role::where('code', Role::BORROWER)->first());

        $this->withSession(['mfa_verified' => true])
            ->actingAs($borrower)
            ->get('/admin/users')
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $borrower->id,
            'module' => 'access',
            'action' => 'role_denied',
        ]);
    }

    public function test_admin_can_force_logout_user_sessions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', Role::ADMIN)->first());
        $target = User::factory()->create();
        UserSession::create([
            'user_id' => $target->id,
            'session_id' => 'target-session',
            'last_activity_at' => now(),
        ]);

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->post(route('admin.users.force-logout', $target), ['current_password' => 'Password123!'])
            ->assertRedirect();

        $this->assertNotNull(UserSession::where('session_id', 'target-session')->first()->force_logged_out_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'force_logout']);
    }

    public function test_user_status_change_requires_current_password(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', Role::ADMIN)->first());
        $target = User::factory()->create(['status' => User::STATUS_ACTIVE]);

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->patch(route('admin.users.status.update', $target), [
                'status' => User::STATUS_SUSPENDED,
                'current_password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame(User::STATUS_ACTIVE, $target->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sensitive_action_password_failed']);

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->patch(route('admin.users.status.update', $target), [
                'status' => User::STATUS_SUSPENDED,
                'current_password' => 'Password123!',
            ])
            ->assertRedirect();

        $this->assertSame(User::STATUS_SUSPENDED, $target->fresh()->status);
    }

    public function test_profile_update_saves_notification_preferences(): void
    {
        $user = User::factory()->create();

        $this->withSession(['mfa_verified' => true])
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Updated User',
                'email' => $user->email,
                'username' => $user->username,
                'phone' => '555-0100',
                'notification_preferences' => [
                    'security' => ['in_app_enabled' => '1', 'email_enabled' => '1'],
                ],
            ])
            ->assertRedirect('/profile');

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'category' => 'security',
            'in_app_enabled' => true,
            'email_enabled' => true,
        ]);
    }
}
