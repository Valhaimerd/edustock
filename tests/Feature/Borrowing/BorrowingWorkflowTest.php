<?php

namespace Tests\Feature\Borrowing;

use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Notification;
use App\Models\ReturnRecord;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowingWorkflowTest extends TestCase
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

    public function test_borrower_submits_multi_item_request_with_audit_and_staff_notifications(): void
    {
        $itemA = $this->item(['asset_code' => 'BR-A', 'quantity_available' => 5, 'quantity_total' => 5]);
        $itemB = $this->item(['asset_code' => 'BR-B', 'quantity_available' => 3, 'quantity_total' => 3]);

        $this->actingAsReady($this->borrower)
            ->post(route('borrow-requests.store'), $this->requestPayload([
                ['item_id' => $itemA->id, 'quantity' => 2],
                ['item_id' => $itemB->id, 'quantity' => 1],
            ]))
            ->assertRedirect();

        $borrowRequest = BorrowRequest::firstOrFail();
        $this->assertSame(BorrowRequest::STATUS_PENDING, $borrowRequest->status);
        $this->assertSame(2, $borrowRequest->items()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'request_submitted']);
        $this->assertGreaterThanOrEqual(2, Notification::where('title', 'Borrow request submitted')->count());
    }

    public function test_validation_blocks_unavailable_over_quantity_bad_dates_inactive_and_duplicate_request(): void
    {
        $item = $this->item(['quantity_available' => 1, 'quantity_total' => 1]);
        $unavailable = $this->item(['asset_code' => 'UNAVAILABLE', 'availability_status' => Item::AVAILABILITY_UNAVAILABLE]);

        $inactive = $this->userWithRole(Role::BORROWER, ['status' => User::STATUS_INACTIVE]);
        $this->actingAsReady($inactive)
            ->post(route('borrow-requests.store'), $this->requestPayload([['item_id' => $item->id, 'quantity' => 1]]))
            ->assertRedirect();

        $this->actingAsReady($this->borrower)
            ->post(route('borrow-requests.store'), $this->requestPayload([['item_id' => $unavailable->id, 'quantity' => 1]]))
            ->assertSessionHasErrors('items.0.item_id');

        $this->actingAsReady($this->borrower)
            ->post(route('borrow-requests.store'), $this->requestPayload([['item_id' => $item->id, 'quantity' => 2]]))
            ->assertSessionHasErrors('items.0.quantity');

        $this->actingAsReady($this->borrower)
            ->post(route('borrow-requests.store'), array_merge($this->requestPayload([['item_id' => $item->id, 'quantity' => 1]]), [
                'requested_at' => now()->toDateString(),
                'due_date' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('due_date');

        $this->actingAsReady($this->borrower)
            ->post(route('borrow-requests.store'), $this->requestPayload([['item_id' => $item->id, 'quantity' => 1]]))
            ->assertRedirect();
        $this->actingAsReady($this->borrower)
            ->post(route('borrow-requests.store'), $this->requestPayload([['item_id' => $item->id, 'quantity' => 1]]))
            ->assertSessionHasErrors('items.0.item_id');
    }

    public function test_borrower_ownership_and_staff_access_restrictions(): void
    {
        $otherBorrower = $this->userWithRole(Role::BORROWER);
        $request = $this->borrowRequest($otherBorrower, BorrowRequest::STATUS_PENDING);

        $this->actingAsReady($this->borrower)->get(route('my-requests.show', $request))->assertForbidden();
        $this->actingAsReady($this->borrower)->get(route('staff.borrow-requests.index'))->assertForbidden();
        $this->actingAsReady($this->staff)->get(route('staff.borrow-requests.index'))->assertOk();
    }

    public function test_staff_can_approve_reject_release_and_cancel_allowed_requests(): void
    {
        $approveRequest = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_PENDING);
        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.approve', $approveRequest), ['row_version' => $approveRequest->row_version, 'remarks' => 'Approved'])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_APPROVED, $approveRequest->fresh()->status);

        $rejectRequest = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_PENDING, 'REJECT-1');
        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.reject', $rejectRequest), ['row_version' => $rejectRequest->row_version])
            ->assertSessionHasErrors('reason');
        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.reject', $rejectRequest), ['row_version' => $rejectRequest->row_version, 'reason' => 'Duplicate'])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_REJECTED, $rejectRequest->fresh()->status);

        $releaseRequest = $approveRequest->fresh();
        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.release', $releaseRequest), ['row_version' => $releaseRequest->row_version, 'remarks' => 'Released'])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_RELEASED, $releaseRequest->fresh()->status);

        $cancelRequest = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_APPROVED, 'CANCEL-1');
        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.cancel', $cancelRequest), ['row_version' => $cancelRequest->row_version, 'remarks' => 'No longer needed'])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_CANCELLED, $cancelRequest->fresh()->status);
    }

    public function test_release_deducts_stock_records_movement_audit_notification_and_row_version(): void
    {
        $borrowRequest = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_APPROVED, 'REL-1', 3);
        $item = $borrowRequest->items()->first()->item;

        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.release', $borrowRequest), ['row_version' => $borrowRequest->row_version])
            ->assertRedirect();

        $this->assertSame(7, $item->fresh()->quantity_available);
        $this->assertSame(2, $borrowRequest->fresh()->row_version);
        $this->assertDatabaseHas('stock_movements', ['item_id' => $item->id, 'movement_type' => StockMovement::TYPE_RELEASE, 'quantity_changed' => 3]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request_released']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->borrower->id, 'title' => 'Borrow request released']);
    }

    public function test_good_partial_damaged_and_lost_returns_update_status_and_stock_correctly(): void
    {
        $partial = $this->releasedRequest('PART-1', 2);
        $line = $partial->items()->first();
        $item = $line->item;

        $this->actingAsReady($this->staff)
            ->post(route('returns.store', $line), ['quantity_returned' => 1, 'return_condition' => ReturnRecord::CONDITION_GOOD])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_PARTIALLY_RETURNED, $partial->fresh()->status);
        $this->assertSame(9, $item->fresh()->quantity_available);

        $this->actingAsReady($this->staff)
            ->post(route('returns.store', $line->fresh()), ['quantity_returned' => 1, 'return_condition' => ReturnRecord::CONDITION_GOOD])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_RETURNED, $partial->fresh()->status);
        $this->assertSame(10, $item->fresh()->quantity_available);

        $damaged = $this->releasedRequest('DMG-1', 1);
        $damagedLine = $damaged->items()->first();
        $this->actingAsReady($this->staff)
            ->post(route('returns.store', $damagedLine), ['quantity_returned' => 1, 'return_condition' => ReturnRecord::CONDITION_DAMAGED])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_DAMAGED, $damaged->fresh()->status);
        $this->assertSame(9, $damagedLine->item->fresh()->quantity_available);

        $lost = $this->releasedRequest('LOST-1', 1);
        $lostLine = $lost->items()->first();
        $this->actingAsReady($this->staff)
            ->post(route('returns.store', $lostLine), ['quantity_returned' => 1, 'return_condition' => ReturnRecord::CONDITION_LOST])
            ->assertRedirect();
        $this->assertSame(BorrowRequest::STATUS_LOST, $lost->fresh()->status);
        $this->assertSame(9, $lostLine->item->fresh()->quantity_available);
        $this->assertDatabaseHas('stock_movements', ['movement_type' => StockMovement::TYPE_LOST, 'quantity_changed' => 0]);
    }

    public function test_overdue_command_marks_released_past_due_and_notifies(): void
    {
        $request = $this->releasedRequest('OD-1', 1, now()->subDay());

        $this->artisan('borrowing:mark-overdue')->assertSuccessful();

        $this->assertSame(BorrowRequest::STATUS_OVERDUE, $request->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request_marked_overdue']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->borrower->id, 'title' => 'Borrow request overdue']);
    }

    public function test_auditor_can_view_but_not_mutate(): void
    {
        $request = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_PENDING);

        $this->actingAsReady($this->auditor)->get(route('borrowing.all'))->assertOk();
        $this->actingAsReady($this->auditor)
            ->post(route('staff.borrow-requests.approve', $request), ['row_version' => $request->row_version])
            ->assertForbidden();
    }

    public function test_stale_row_version_blocks_transition_and_audits_conflict(): void
    {
        $request = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_PENDING);
        $request->update(['row_version' => 3]);

        $this->actingAsReady($this->staff)
            ->post(route('staff.borrow-requests.approve', $request), ['row_version' => 2])
            ->assertSessionHasErrors('row_version');

        $this->assertSame(BorrowRequest::STATUS_PENDING, $request->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'optimistic_lock_conflict']);
    }

    private function userWithRole(string $roleCode, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge(['mfa_enabled' => false, 'status' => User::STATUS_ACTIVE], $overrides));
        $user->roles()->attach(Role::where('code', $roleCode)->firstOrFail());

        return $user;
    }

    private function actingAsReady(User $user): self
    {
        return $this->withSession(['mfa_verified' => true])->actingAs($user);
    }

    private function requestPayload(array $items): array
    {
        return [
            'purpose' => 'Classroom activity',
            'requested_at' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
            'remarks' => 'Need equipment',
            'items' => $items,
        ];
    }

    private function item(array $overrides = []): Item
    {
        return Item::create(array_merge([
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'asset_code' => 'ASSET-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => 'LCD Projector',
            'description' => 'Demo item',
            'quantity_available' => 10,
            'quantity_total' => 10,
            'low_stock_threshold' => 2,
            'condition_status' => Item::CONDITION_GOOD,
            'availability_status' => Item::AVAILABILITY_AVAILABLE,
            'unit' => 'pcs',
            'row_version' => 1,
        ], $overrides));
    }

    private function borrowRequest(User $borrower, string $status, string $requestNo = 'BR-TEST-1', int $quantity = 1): BorrowRequest
    {
        $item = $this->item(['asset_code' => $requestNo.'-ITEM']);
        $request = BorrowRequest::create([
            'request_no' => $requestNo,
            'borrower_id' => $borrower->id,
            'approved_by' => in_array($status, [BorrowRequest::STATUS_APPROVED, BorrowRequest::STATUS_RELEASED], true) ? $this->staff->id : null,
            'purpose' => 'Testing workflow',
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
            'quantity_requested' => $quantity,
            'quantity_released' => $status === BorrowRequest::STATUS_RELEASED ? $quantity : 0,
            'condition_before' => Item::CONDITION_GOOD,
        ]);

        return $request;
    }

    private function releasedRequest(string $requestNo, int $quantity, $dueDate = null): BorrowRequest
    {
        $request = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_RELEASED, $requestNo, $quantity);
        $line = $request->items()->first();
        $item = $line->item;
        $item->update(['quantity_available' => $item->quantity_available - $quantity]);
        $request->update(['due_date' => $dueDate ?? now()->addDays(3)]);

        return $request->fresh();
    }
}
