<?php

namespace Tests\Feature\Reports;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\Category;
use App\Models\GeneratedReport;
use App\Models\Item;
use App\Models\Location;
use App\Models\ReportConfig;
use App\Models\ReportSchedule;
use App\Models\Role;
use App\Models\User;
use App\Mail\ReportPdfMail;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $auditor;

    private User $borrower;

    private Category $category;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');

        $this->admin = $this->userWithRole(Role::ADMIN);
        $this->auditor = $this->userWithRole(Role::AUDITOR);
        $this->borrower = $this->userWithRole(Role::BORROWER);
        $this->category = Category::create(['name' => 'Electronics', 'code' => 'electronics', 'status' => 'active']);
        $this->location = Location::create(['name' => 'ICT Lab', 'status' => 'active']);
        $this->seedReportData();
    }

    public function test_admin_can_open_report_center_and_preview_each_required_report(): void
    {
        $this->actingAsReady($this->admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Report Center');

        foreach (['user_activity', 'transaction_summary', 'audit_trail', 'system_usage', 'inventory_summary', 'borrowing_summary'] as $type) {
            $this->actingAsReady($this->admin)
                ->get(route('reports.preview', $type))
                ->assertOk()
                ->assertSee('Generated Preview');
        }
    }

    public function test_auditor_can_preview_and_export_but_cannot_schedule(): void
    {
        $this->actingAsReady($this->auditor)
            ->get(route('reports.preview', 'audit_trail'))
            ->assertOk();

        $this->actingAsReady($this->auditor)
            ->get(route('reports.export.csv', 'audit_trail'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAsReady($this->auditor)
            ->post(route('reports.schedules.store'), [
                'name' => 'Auditor schedule',
                'report_type' => 'audit_trail',
                'frequency' => 'monthly',
                'recipient_emails' => $this->auditor->email,
            ])
            ->assertForbidden();
    }

    public function test_report_filters_change_output_rows(): void
    {
        AuditLog::create([
            'user_id' => $this->admin->id,
            'module' => 'settings',
            'action' => 'settings_updated',
            'severity' => AuditLog::SEVERITY_INFO,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $this->actingAsReady($this->admin)
            ->get(route('reports.preview', ['audit_trail', 'date_from' => now()->subDay()->toDateString(), 'module' => 'inventory']))
            ->assertOk()
            ->assertSee('item_created')
            ->assertDontSee('settings_updated');
    }

    public function test_csv_excel_and_pdf_exports_create_report_evidence(): void
    {
        $this->actingAsReady($this->admin)
            ->get(route('reports.export.csv', 'inventory_summary'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAsReady($this->admin)
            ->get(route('reports.export.excel', 'inventory_summary'))
            ->assertOk();

        $this->actingAsReady($this->admin)
            ->get(route('reports.download.pdf', 'inventory_summary'))
            ->assertOk();

        $this->assertSame(3, GeneratedReport::where('report_type', 'inventory_summary')->count());
        $this->assertDatabaseHas('export_logs', ['module' => 'reports', 'format' => 'csv']);
        $this->assertDatabaseHas('export_logs', ['module' => 'reports', 'format' => 'xlsx']);
        $this->assertDatabaseHas('export_logs', ['module' => 'reports', 'format' => 'pdf']);
    }

    public function test_favorite_report_config_and_schedule_can_be_saved(): void
    {
        $this->actingAsReady($this->admin)
            ->post(route('reports.favorites.store'), [
                'name' => 'Monthly Audit Review',
                'report_type' => 'audit_trail',
                'filters' => ['module' => 'inventory'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('report_configs', ['name' => 'Monthly Audit Review', 'report_type' => 'audit_trail']);

        $this->actingAsReady($this->admin)
            ->post(route('reports.schedules.store'), [
                'name' => 'Monthly Inventory',
                'report_type' => 'inventory_summary',
                'frequency' => 'monthly',
                'recipient_emails' => 'admin@edustock.local,staff@edustock.local',
                'filters' => ['category_id' => $this->category->id],
            ])
            ->assertRedirect();

        $this->assertSame(2, ReportConfig::count());
        $this->assertSame(1, ReportSchedule::count());
        $this->assertDatabaseHas('audit_logs', ['module' => 'reports', 'action' => 'report_schedule_created']);
    }

    public function test_report_pdf_can_be_emailed_to_one_validated_recipient(): void
    {
        Mail::fake();

        $this->actingAsReady($this->admin)
            ->post(route('reports.email.pdf', 'inventory_summary'), [
                'recipient_email' => 'receiver@example.com',
                'filters' => ['category_id' => $this->category->id],
            ])
            ->assertRedirect();

        Mail::assertSent(ReportPdfMail::class, fn (ReportPdfMail $mail) => $mail->hasTo('receiver@example.com'));
        $this->assertDatabaseHas('generated_reports', [
            'report_type' => 'inventory_summary',
            'file_type' => 'pdf',
        ]);
        $this->assertNotNull(GeneratedReport::latest()->first()?->emailed_at);
        $this->assertDatabaseHas('audit_logs', ['module' => 'reports', 'action' => 'report_pdf_emailed']);
    }

    public function test_due_scheduled_reports_are_generated_and_emailed(): void
    {
        Mail::fake();

        $config = ReportConfig::create([
            'user_id' => $this->admin->id,
            'name' => 'Due Inventory Schedule',
            'report_type' => 'inventory_summary',
            'filters_json' => ['category_id' => (string) $this->category->id],
            'columns_json' => [],
        ]);
        $schedule = ReportSchedule::create([
            'report_config_id' => $config->id,
            'frequency' => 'weekly',
            'recipient_emails_json' => ['admin@example.com', 'staff@example.com'],
            'next_run_at' => now()->subMinute(),
            'is_enabled' => true,
        ]);

        $this->artisan('edustock:reports:send-scheduled')
            ->expectsOutput('Scheduled report #'.$schedule->id.' sent to 2 recipient(s).')
            ->assertSuccessful();

        Mail::assertSent(ReportPdfMail::class, 2);
        $this->assertTrue($schedule->fresh()->next_run_at->gt(now()));
        $this->assertDatabaseHas('generated_reports', [
            'report_type' => 'inventory_summary',
            'file_type' => 'pdf',
        ]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'reports', 'action' => 'scheduled_report_sent']);
    }

    private function seedReportData(): void
    {
        $item = Item::create([
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'asset_code' => 'RPT-001',
            'name' => 'Report Projector',
            'quantity_available' => 5,
            'quantity_total' => 5,
            'low_stock_threshold' => 1,
            'unit' => 'pcs',
            'condition_status' => Item::CONDITION_GOOD,
            'availability_status' => Item::AVAILABILITY_AVAILABLE,
            'row_version' => 1,
        ]);

        $request = BorrowRequest::create([
            'request_no' => 'RPT-BR-001',
            'borrower_id' => $this->borrower->id,
            'approved_by' => $this->admin->id,
            'purpose' => 'Report test',
            'status' => BorrowRequest::STATUS_APPROVED,
            'requested_at' => now(),
            'due_date' => now()->addDays(3),
            'approved_at' => now(),
            'row_version' => 1,
        ]);
        BorrowRequestItem::create([
            'borrow_request_id' => $request->id,
            'item_id' => $item->id,
            'quantity_requested' => 2,
            'quantity_released' => 0,
            'condition_before' => Item::CONDITION_GOOD,
        ]);

        AuditLog::create([
            'user_id' => $this->admin->id,
            'module' => 'inventory',
            'action' => 'item_created',
            'severity' => AuditLog::SEVERITY_INFO,
            'new_values_json' => ['asset_code' => 'RPT-001'],
        ]);
        AccessLog::create([
            'user_id' => $this->admin->id,
            'route_name' => 'inventory.items.index',
            'module' => 'inventory',
            'status_code' => 200,
        ]);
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
