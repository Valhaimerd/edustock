<?php

namespace Tests\Feature\Logs;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Models\ErrorLog;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogViewerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $auditor;
    private User $borrower;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = $this->userWithRole(Role::ADMIN);
        $this->auditor = $this->userWithRole(Role::AUDITOR);
        $this->borrower = $this->userWithRole(Role::BORROWER);
    }

    public function test_admin_and_auditor_can_view_logs_but_borrower_cannot(): void
    {
        AuditLog::create(['user_id' => $this->admin->id, 'module' => 'inventory', 'action' => 'item_created', 'severity' => 'info']);

        $this->actingAsReady($this->admin)->get(route('admin.audit-logs.index'))->assertOk()->assertSee('item_created');
        $this->actingAsReady($this->auditor)->get(route('admin.audit-logs.index'))->assertOk()->assertSee('item_created');
        $this->actingAsReady($this->borrower)->get(route('admin.audit-logs.index'))->assertForbidden();
    }

    public function test_filters_detail_and_csv_export_work(): void
    {
        $log = AuditLog::create([
            'user_id' => $this->admin->id,
            'module' => 'security',
            'action' => 'suspicious_activity',
            'severity' => 'warning',
            'ip_address' => '127.0.0.9',
            'old_values_json' => ['status' => 'old'],
            'new_values_json' => ['status' => 'new'],
        ]);

        $this->actingAsReady($this->admin)
            ->get(route('admin.audit-logs.index', ['module' => 'security', 'severity' => 'warning']))
            ->assertOk()
            ->assertSee('suspicious_activity');

        $this->actingAsReady($this->admin)
            ->get(route('admin.audit-logs.index', ['suspicious' => 1]))
            ->assertOk()
            ->assertSee('Suspicious activity filter active')
            ->assertSee('suspicious_activity');

        $this->actingAsReady($this->admin)
            ->get(route('admin.audit-logs.show', $log))
            ->assertOk()
            ->assertSee('Old values')
            ->assertSee('new');

        $this->actingAsReady($this->admin)
            ->get(route('admin.audit-logs.export', ['module' => 'security']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_archive_command_marks_only_old_logs(): void
    {
        $oldAudit = AuditLog::create(['module' => 'old', 'action' => 'old', 'severity' => 'info']);
        $oldAudit->forceFill(['created_at' => now()->subDays(91), 'updated_at' => now()->subDays(91)])->save();
        AuditLog::create(['module' => 'new', 'action' => 'new', 'severity' => 'info']);
        $login = LoginLog::create(['status' => 'success']);
        $login->forceFill(['created_at' => now()->subDays(91), 'updated_at' => now()->subDays(91)])->save();
        $access = AccessLog::create(['status_code' => 403]);
        $access->forceFill(['created_at' => now()->subDays(91), 'updated_at' => now()->subDays(91)])->save();
        $error = ErrorLog::create(['module' => 'test', 'severity' => 'warning', 'error_type' => 'Demo', 'message' => 'Old']);
        $error->forceFill(['created_at' => now()->subDays(91), 'updated_at' => now()->subDays(91)])->save();

        $this->artisan('edustock:logs:archive')->assertSuccessful();

        $this->assertNotNull(AuditLog::where('module', 'old')->first()->archived_at);
        $this->assertNull(AuditLog::where('module', 'new')->first()->archived_at);
        $this->assertNotNull(LoginLog::first()->archived_at);
        $this->assertNotNull(AccessLog::first()->archived_at);
        $this->assertNotNull(ErrorLog::first()->archived_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'logs_archived']);
    }

    public function test_sensitive_fields_are_redacted_recursively(): void
    {
        $log = app(AuditService::class)->record('security', 'secret_test', $this->admin, metadata: [
            'password' => 'secret',
            'nested' => ['api_token' => 'token', 'safe' => 'visible'],
        ]);

        $this->assertSame('[redacted]', $log->metadata_json['password']);
        $this->assertSame('[redacted]', $log->metadata_json['nested']['api_token']);
        $this->assertSame('visible', $log->metadata_json['nested']['safe']);
    }

    private function userWithRole(string $roleCode): User
    {
        $user = User::factory()->create(['mfa_enabled' => false]);
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }

    private function actingAsReady(User $user): self
    {
        return $this->withSession(['mfa_verified' => true])->actingAs($user);
    }
}
