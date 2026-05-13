<?php

namespace Tests\Feature\Security;

use App\Models\BackupRecord;
use App\Models\Notification;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Batch9SystemControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_backups_and_run_file_backup(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is not installed.');
        }

        Mail::fake();
        $admin = $this->admin();
        Storage::disk('public')->put('items/demo.txt', 'demo upload');

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->get('/admin/backups')
            ->assertOk()
            ->assertSee('Backup Management');

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->post('/admin/backups', ['type' => 'files'])
            ->assertRedirect();

        $backup = BackupRecord::latest()->first();
        $this->assertSame('files', $backup->backup_type);
        $this->assertSame(BackupRecord::STATUS_SUCCESS, $backup->status);
        $this->assertNotEmpty($backup->checksum_sha256);
        $this->assertGreaterThan(0, $backup->file_size);
        $this->assertDatabaseHas('audit_logs', ['module' => 'backup', 'action' => 'backup_succeeded']);
        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_SYSTEM,
            'title' => 'EduStock backup completed',
        ]);
    }

    public function test_non_admin_cannot_access_backups_or_settings(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $borrower = User::factory()->create();
        $borrower->roles()->attach(Role::where('code', Role::BORROWER)->first());

        $this->withSession(['mfa_verified' => true])
            ->actingAs($borrower)
            ->get('/admin/backups')
            ->assertForbidden();

        $this->withSession(['mfa_verified' => true])
            ->actingAs($borrower)
            ->get('/settings')
            ->assertForbidden();
    }

    public function test_database_backup_command_fails_safely_without_pg_dump(): void
    {
        Mail::fake();
        $this->admin();
        config(['backup.pg_dump_path' => base_path('missing-pg-dump')]);
        $this->artisan('edustock:backup database')->assertFailed();

        $this->assertDatabaseHas('backups', [
            'backup_type' => 'database',
            'status' => BackupRecord::STATUS_FAILED,
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_CRITICAL,
            'title' => 'EduStock backup failed',
        ]);
    }

    public function test_backup_command_accepts_notify_flag_for_demo_scripts(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is not installed.');
        }

        Mail::fake();
        $this->admin();
        Storage::disk('public')->put('items/demo.txt', 'demo upload');

        $this->artisan('edustock:backup files --notify')
            ->expectsOutputToContain('Notification flag accepted.')
            ->assertSuccessful();

        $this->assertDatabaseHas('backups', [
            'backup_type' => 'files',
            'status' => BackupRecord::STATUS_SUCCESS,
        ]);
    }

    public function test_cleanup_marks_expired_unprotected_backups_deleted(): void
    {
        Storage::disk('local')->put('backups/old.sql', 'old backup');
        Setting::updateOrCreate(['group' => 'backup', 'key' => 'retention_days'], ['value' => '30']);
        BackupRecord::create([
            'backup_type' => 'database',
            'status' => BackupRecord::STATUS_SUCCESS,
            'destination' => 'local',
            'file_path' => 'backups/old.sql',
            'file_size' => 10,
            'checksum_sha256' => hash('sha256', 'old backup'),
            'started_at' => now()->subDays(40),
            'finished_at' => now()->subDays(40),
            'completed_at' => now()->subDays(40),
            'metadata_json' => ['retention_days' => 30],
        ]);

        $this->artisan('edustock:backups:cleanup')->assertSuccessful();

        $this->assertDatabaseHas('backups', ['file_path' => 'backups/old.sql', 'status' => BackupRecord::STATUS_DELETED]);
        Storage::disk('local')->assertMissing('backups/old.sql');
    }

    public function test_settings_update_sanitizes_values_and_audits_change(): void
    {
        $admin = $this->admin();

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->patch('/settings', $this->settingsPayload([
                'branding' => ['site_name' => '<b>EduStock Clean</b>', 'theme_color' => '#047857'],
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'group' => 'branding',
            'key' => 'site_name',
            'value' => 'EduStock Clean',
        ]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'settings', 'action' => 'settings_updated']);
        $this->assertDatabaseHas('settings', [
            'group' => 'backup',
            'key' => 'destination_status',
            'value' => 'local',
        ]);
    }

    public function test_maintenance_mode_blocks_non_admin_and_allows_admin(): void
    {
        $admin = $this->admin();
        $borrower = User::factory()->create();
        $borrower->roles()->attach(Role::where('code', Role::BORROWER)->first());
        Setting::updateOrCreate(['group' => 'maintenance', 'key' => 'enabled'], ['value' => '1']);
        Setting::updateOrCreate(['group' => 'maintenance', 'key' => 'message'], ['value' => 'Scheduled work']);

        $this->withSession(['mfa_verified' => true])
            ->actingAs($borrower)
            ->get('/dashboard')
            ->assertStatus(503)
            ->assertSee('Scheduled work');

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->get('/admin/maintenance')
            ->assertOk();
    }

    public function test_security_headers_are_added(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');

        $this->get('https://localhost/')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', Role::ADMIN)->first());

        return $admin;
    }

    private function settingsPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'branding' => ['site_name' => 'EduStock', 'theme_color' => '#047857'],
            'email' => ['smtp_host' => 'smtp.example.com', 'smtp_port' => 587, 'from_address' => 'noreply@edustock.local'],
            'security' => ['password_min_length' => 8, 'session_timeout_minutes' => 30, 'lockout_minutes' => 15],
            'backup' => [
                'retention_days' => 30,
                'recipient_email' => 'admin@edustock.local',
                'destination' => 'local protected storage',
                'destination_status' => 'local',
                'external_destination' => 'simulated',
                'database_schedule' => 'weekly_2am',
                'files_schedule' => 'weekly_sunday_2am',
                'full_schedule' => 'monthly_first_day_2am',
            ],
            'notifications' => ['default_in_app' => 1, 'default_email' => 1],
            'maintenance' => ['message' => 'EduStock is temporarily unavailable for scheduled maintenance.'],
            'api' => ['rate_limit_per_minute' => 100, 'docs_link' => 'http://localhost/docs/api-documentation'],
        ], $overrides);
    }
}
