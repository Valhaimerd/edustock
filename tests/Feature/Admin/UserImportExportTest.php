<?php

namespace Tests\Feature\Admin;

use App\Models\ExportLog;
use App\Models\ImportBatch;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserImportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_users_without_password_fields(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = $this->userWithRole(Role::ADMIN);
        $borrower = $this->userWithRole(Role::BORROWER, ['email' => 'exported@example.test', 'name' => 'Exported User']);

        $response = $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->get(route('admin.users.export', ['email_search' => 'exported']));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('exported@example.test', $csv);
        $this->assertStringNotContainsString('password', $csv);
        $this->assertStringNotContainsString($borrower->password, $csv);
        $this->assertDatabaseHas('export_logs', ['module' => 'users', 'format' => 'csv']);
        $this->assertSame(1, ExportLog::where('module', 'users')->count());
    }

    public function test_admin_can_preview_and_commit_user_csv_import_with_duplicate_detection(): void
    {
        Notification::fake();
        $this->seed(RolePermissionSeeder::class);
        $admin = $this->userWithRole(Role::ADMIN);
        User::factory()->create(['email' => 'duplicate@example.test', 'username' => 'duplicate']);

        $csv = implode("\n", [
            'name,email,username,phone,status,roles,mfa_enabled',
            'Imported One,imported.one@example.test,imported_one,555-0100,active,borrower,false',
            'Duplicate Email,duplicate@example.test,new_duplicate,555-0101,active,borrower,false',
            'Duplicate In File,imported.one@example.test,imported_two,555-0102,active,borrower,false',
        ]);

        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $this->withSession(['mfa_verified' => true])
            ->actingAs($admin)
            ->post(route('admin.users.import.preview'), ['file' => $file])
            ->assertRedirect(route('admin.users.index'));

        $preview = session('users_import_preview');
        $this->assertSame(3, $preview['total_rows']);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame(2, $preview['failure_count']);

        $this->withSession(['mfa_verified' => true, 'users_import_preview' => $preview])
            ->actingAs($admin)
            ->post(route('admin.users.import.commit'))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['email' => 'imported.one@example.test', 'status' => User::STATUS_ACTIVE]);
        $this->assertDatabaseHas('import_batches', ['import_type' => 'users', 'success_count' => 1, 'failure_count' => 2]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'import', 'action' => 'users_import_committed']);
        $this->assertNotNull(ImportBatch::where('import_type', 'users')->firstOrFail()->error_report_path);
    }

    private function userWithRole(string $roleCode, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge(['mfa_enabled' => false], $overrides));
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }
}
