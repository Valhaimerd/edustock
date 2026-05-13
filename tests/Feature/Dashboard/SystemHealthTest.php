<?php

namespace Tests\Feature\Dashboard;

use App\Models\BackupRecord;
use App\Models\AuditLog;
use App\Models\ErrorLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemHealthTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = $this->userWithRole(Role::ADMIN);
    }

    public function test_system_health_payload_reports_database_storage_backup_and_errors(): void
    {
        BackupRecord::create([
            'backup_type' => 'database',
            'status' => BackupRecord::STATUS_SUCCESS,
            'destination' => 'local',
            'started_at' => now()->subMinutes(5),
            'finished_at' => now()->subMinutes(4),
        ]);
        ErrorLog::create([
            'module' => 'dashboard',
            'severity' => 'warning',
            'error_type' => 'DemoError',
            'message' => 'Open dashboard error',
        ]);
        AuditLog::create([
            'user_id' => $this->admin->id,
            'module' => 'security',
            'action' => 'access_denied',
            'severity' => AuditLog::SEVERITY_WARNING,
        ]);

        $response = $this->actingAsReady($this->admin)->getJson(route('dashboard.data'));

        $response->assertOk()
            ->assertJsonPath('health.database.status', 'connected')
            ->assertJsonPath('health.latest_backup.status', BackupRecord::STATUS_SUCCESS)
            ->assertJsonPath('health.error_count', 1)
            ->assertJsonPath('health.suspicious_activity', 1);

        $this->assertArrayHasKey('usage_percent', $response->json('health.storage'));
        $this->assertArrayHasKey('generation_ms', $response->json('health'));
        $this->assertTrue(collect($response->json('cards'))->contains('key', 'suspicious_activity'));
    }

    private function userWithRole(string $roleCode): User
    {
        $user = User::factory()->create(['mfa_enabled' => false, 'status' => User::STATUS_ACTIVE]);
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }

    private function actingAsReady(User $user): self
    {
        return $this->withSession(['mfa_verified' => true])->actingAs($user);
    }
}
