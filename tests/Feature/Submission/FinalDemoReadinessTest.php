<?php

namespace Tests\Feature\Submission;

use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Notification;
use App\Models\ReturnRecord;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FinalDemoReadinessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private User $borrower;

    private User $auditor;

    private Category $category;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN);
        $this->staff = $this->userWithRole(Role::INVENTORY_STAFF);
        $this->borrower = $this->userWithRole(Role::BORROWER);
        $this->auditor = $this->userWithRole(Role::AUDITOR);
        $this->category = Category::create(['name' => 'Electronics', 'code' => 'electronics', 'status' => 'active']);
        $this->location = Location::create(['name' => 'ICT Lab', 'status' => 'active']);
    }

    public function test_01_valid_login_reaches_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => $this->borrower->email,
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticatedAs($this->borrower);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_02_invalid_login_and_lockout_are_enforced(): void
    {
        User::factory()->create()->roles()->attach(Role::where('code', Role::ADMIN)->first());
        $target = User::factory()->create(['email' => 'lockout-final@example.test']);

        $this->post('/login', [
            'login' => $target->email,
            'password' => 'wrong-password',
        ]);
        $this->assertGuest();
        $this->assertDatabaseHas('login_logs', ['email_attempted' => $target->email, 'status' => 'failed']);

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $payload = [
                'login' => $target->email,
                'password' => 'wrong-password',
            ];

            if ($attempt >= 3) {
                $payload['captcha_answer'] = '0';
            }

            $this->post('/login', $payload);
        }

        $this->assertSame(User::STATUS_LOCKED, $target->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_locked']);
    }

    public function test_03_password_policy_rejects_weak_user_password(): void
    {
        Mail::fake();
        $role = Role::where('code', Role::BORROWER)->firstOrFail();

        $this->actingAsReady($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Weak Password User',
                'email' => 'weak-password@example.test',
                'username' => 'weakpass',
                'status' => User::STATUS_ACTIVE,
                'roles' => [$role->id],
                'password' => 'weak',
                'password_confirmation' => 'weak',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_04_admin_can_access_admin_dashboard(): void
    {
        $this->actingAsReady($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_05_borrower_cannot_access_admin_pages(): void
    {
        $this->actingAsReady($this->borrower)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_06_admin_can_create_user(): void
    {
        Mail::fake();
        $role = Role::where('code', Role::BORROWER)->firstOrFail();

        $this->actingAsReady($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Created Demo User',
                'email' => 'created-demo@example.test',
                'username' => 'createddemo',
                'status' => User::STATUS_ACTIVE,
                'roles' => [$role->id],
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'created-demo@example.test', 'status' => User::STATUS_ACTIVE]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'users', 'action' => 'user_created']);
    }

    public function test_07_admin_can_suspend_user(): void
    {
        $this->actingAsReady($this->admin)
            ->patch(route('admin.users.status.update', $this->borrower), ['status' => User::STATUS_SUSPENDED, 'current_password' => 'Password123!'])
            ->assertRedirect();

        $this->assertSame(User::STATUS_SUSPENDED, $this->borrower->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['module' => 'users', 'action' => 'user_suspended']);
    }

    public function test_08_staff_can_create_inventory_item(): void
    {
        $this->actingAsReady($this->staff)
            ->post(route('inventory.items.store'), $this->itemPayload(['asset_code' => 'FINAL-STF-001']))
            ->assertRedirect();

        $this->assertDatabaseHas('items', ['asset_code' => 'FINAL-STF-001']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item_created']);
    }

    public function test_09_item_validation_rejects_missing_fields(): void
    {
        $this->actingAsReady($this->staff)
            ->post(route('inventory.items.store'), [])
            ->assertSessionHasErrors([
                'asset_code',
                'name',
                'category_id',
                'location_id',
                'quantity',
                'unit',
                'low_stock_threshold',
                'condition_status',
                'availability_status',
            ]);
    }

    public function test_10_low_stock_creates_warning_notification(): void
    {
        $this->actingAsReady($this->staff)
            ->post(route('inventory.items.store'), $this->itemPayload([
                'asset_code' => 'FINAL-LOW-001',
                'quantity' => 1,
                'low_stock_threshold' => 2,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('items', [
            'asset_code' => 'FINAL-LOW-001',
            'availability_status' => Item::AVAILABILITY_LOW_STOCK,
        ]);
        $this->assertDatabaseHas('notifications', ['type' => Notification::TYPE_WARNING]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'low_stock_detected']);
    }

    public function test_11_borrower_can_submit_borrow_request(): void
    {
        $item = $this->item(['asset_code' => 'FINAL-BR-001']);

        $this->actingAsReady($this->borrower)
            ->post(route('borrow-requests.store'), $this->borrowPayload($item))
            ->assertRedirect();

        $this->assertDatabaseHas('borrow_requests', ['borrower_id' => $this->borrower->id, 'status' => BorrowRequest::STATUS_PENDING]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request_submitted']);
    }

    public function test_12_staff_can_approve_request(): void
    {
        $borrowRequest = $this->borrowRequest(BorrowRequest::STATUS_PENDING, 'FINAL-APP-001');

        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.approve', $borrowRequest), [
                'row_version' => $borrowRequest->row_version,
                'remarks' => 'Approved for demo.',
            ])
            ->assertRedirect();

        $this->assertSame(BorrowRequest::STATUS_APPROVED, $borrowRequest->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request_approved']);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->borrower->id,
            'title' => 'Borrow request approved',
        ]);
    }

    public function test_13_staff_can_release_request(): void
    {
        $borrowRequest = $this->borrowRequest(BorrowRequest::STATUS_APPROVED, 'FINAL-REL-001');

        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.release', $borrowRequest), ['row_version' => $borrowRequest->row_version])
            ->assertRedirect();

        $this->assertSame(BorrowRequest::STATUS_RELEASED, $borrowRequest->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request_released']);
    }

    public function test_14_staff_can_process_return(): void
    {
        $borrowRequest = $this->releasedRequest('FINAL-RET-001');
        $line = $borrowRequest->items()->firstOrFail();

        $this->actingAsReady($this->staff)
            ->post(route('returns.store', $line), [
                'quantity_returned' => 1,
                'return_condition' => ReturnRecord::CONDITION_GOOD,
                'remarks' => 'Returned during final demo test.',
            ])
            ->assertRedirect();

        $this->assertSame(BorrowRequest::STATUS_RETURNED, $borrowRequest->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'return_recorded']);
    }

    public function test_15_audit_log_is_created_for_important_action(): void
    {
        $this->actingAsReady($this->staff)
            ->post(route('inventory.items.store'), $this->itemPayload(['asset_code' => 'FINAL-AUD-001']))
            ->assertRedirect();

        $this->assertTrue(AuditLog::where('module', 'inventory')->where('action', 'item_created')->exists());
    }

    public function test_16_notification_is_created_for_request_approval(): void
    {
        $borrowRequest = $this->borrowRequest(BorrowRequest::STATUS_PENDING, 'FINAL-NOTIF-001');

        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.approve', $borrowRequest), [
                'row_version' => $borrowRequest->row_version,
                'remarks' => 'Approved for notification evidence.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->borrower->id,
            'title' => 'Borrow request approved',
        ]);
    }

    public function test_17_report_route_loads_for_admin(): void
    {
        $this->actingAsReady($this->admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Report Center');
    }

    public function test_18_backup_page_is_admin_only(): void
    {
        $this->actingAsReady($this->admin)
            ->get(route('admin.backups.index'))
            ->assertOk();

        $this->actingAsReady($this->borrower)
            ->get(route('admin.backups.index'))
            ->assertForbidden();
    }

    public function test_19_settings_page_is_admin_only(): void
    {
        $this->actingAsReady($this->admin)
            ->get(route('settings.index'))
            ->assertOk();

        $this->actingAsReady($this->borrower)
            ->get(route('settings.index'))
            ->assertForbidden();
    }

    public function test_20_auditor_is_read_only(): void
    {
        $item = $this->item(['asset_code' => 'FINAL-AUDITOR-001']);

        $this->actingAsReady($this->auditor)
            ->get(route('inventory.items.index'))
            ->assertOk();

        $this->actingAsReady($this->auditor)
            ->put(route('inventory.items.update', $item), $this->itemPayload([
                'asset_code' => 'FINAL-AUDITOR-001',
                'row_version' => $item->row_version,
            ]))
            ->assertForbidden();
    }

    private function userWithRole(string $roleCode, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'mfa_enabled' => false,
            'status' => User::STATUS_ACTIVE,
        ], $overrides));

        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }

    private function actingAsReady(User $user): self
    {
        return $this->withSession(['mfa_verified' => true])->actingAs($user);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function itemPayload(array $overrides = []): array
    {
        return array_merge([
            'asset_code' => 'FINAL-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => 'LCD Projector',
            'description' => 'Demo item',
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'brand' => 'Epson',
            'model' => 'X1',
            'serial_number' => 'SN'.fake()->unique()->numberBetween(1000, 9999),
            'quantity' => 10,
            'unit' => 'pcs',
            'low_stock_threshold' => 2,
            'condition_status' => Item::CONDITION_GOOD,
            'availability_status' => Item::AVAILABILITY_AVAILABLE,
            'purchase_date' => '2026-01-01',
            'purchase_cost' => '1200.00',
            'row_version' => 1,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function item(array $overrides = []): Item
    {
        $payload = $this->itemPayload($overrides);
        $payload['quantity_available'] = $payload['quantity_available'] ?? $payload['quantity'];
        $payload['quantity_total'] = $payload['quantity_total'] ?? $payload['quantity'];
        unset($payload['quantity']);

        return Item::create($payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function borrowPayload(Item $item): array
    {
        return [
            'purpose' => 'Final demo classroom activity',
            'requested_at' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
            'remarks' => 'Needed for presentation.',
            'items' => [
                ['item_id' => $item->id, 'quantity' => 1],
            ],
        ];
    }

    private function borrowRequest(string $status, string $requestNo): BorrowRequest
    {
        $item = $this->item(['asset_code' => $requestNo.'-ITEM']);
        $request = BorrowRequest::create([
            'request_no' => $requestNo,
            'borrower_id' => $this->borrower->id,
            'approved_by' => in_array($status, [BorrowRequest::STATUS_APPROVED, BorrowRequest::STATUS_RELEASED], true) ? $this->staff->id : null,
            'purpose' => 'Testing final demo workflow',
            'status' => $status,
            'requested_at' => now(),
            'due_date' => now()->addDays(3),
            'approved_at' => in_array($status, [BorrowRequest::STATUS_APPROVED, BorrowRequest::STATUS_RELEASED], true) ? now() : null,
            'released_at' => $status === BorrowRequest::STATUS_RELEASED ? now() : null,
            'row_version' => 1,
        ]);

        BorrowRequestItem::create([
            'borrow_request_id' => $request->id,
            'item_id' => $item->id,
            'quantity_requested' => 1,
            'quantity_released' => $status === BorrowRequest::STATUS_RELEASED ? 1 : 0,
            'condition_before' => Item::CONDITION_GOOD,
        ]);

        return $request;
    }

    private function releasedRequest(string $requestNo): BorrowRequest
    {
        $request = $this->borrowRequest(BorrowRequest::STATUS_RELEASED, $requestNo);
        $line = $request->items()->firstOrFail();
        $line->item->update(['quantity_available' => $line->item->quantity_available - 1]);

        return $request->fresh();
    }
}
