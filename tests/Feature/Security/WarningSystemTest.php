<?php

namespace Tests\Feature\Security;

use App\Models\Notification;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\WarningService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WarningSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $borrower;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = $this->userWithRole(Role::ADMIN);
        $this->borrower = $this->userWithRole(Role::BORROWER);
    }

    public function test_storage_warning_command_creates_admin_warning(): void
    {
        Setting::create(['group' => 'storage', 'key' => 'demo_capacity_mb', 'value' => '1']);
        Setting::create(['group' => 'storage', 'key' => 'warning_threshold_percent', 'value' => '0']);

        $this->artisan('edustock:storage:check')->assertSuccessful();

        $this->assertDatabaseHas('notifications', ['user_id' => $this->admin->id, 'title' => 'Storage capacity warning']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'storage_warning']);
    }

    public function test_backup_failure_helper_creates_critical_alert(): void
    {
        Mail::fake();

        app(WarningService::class)->notifyBackupFailure('Backup failed during test.', ['backup_type' => 'database']);

        $notification = Notification::where('title', 'Backup failure')->firstOrFail();
        $this->assertSame(Notification::TYPE_CRITICAL, $notification->type);
        $this->assertNotNull($notification->sms_simulated_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup_failed']);
    }

    public function test_denied_access_creates_access_and_audit_log(): void
    {
        $this->withSession(['mfa_verified' => true])->actingAs($this->borrower)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->assertDatabaseHas('access_logs', ['user_id' => $this->borrower->id, 'status_code' => 403]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'role_denied']);
    }

    private function userWithRole(string $roleCode): User
    {
        $user = User::factory()->create(['mfa_enabled' => false]);
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }
}
