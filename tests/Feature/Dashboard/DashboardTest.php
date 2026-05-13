<?php

namespace Tests\Feature\Dashboard;

use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_each_role_can_access_dashboard_view(): void
    {
        foreach ([$this->admin, $this->staff, $this->borrower, $this->auditor] as $user) {
            $this->actingAsReady($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-dashboard-root', false)
                ->assertSee('data-dashboard-refresh', false)
                ->assertSee('data-dashboard-chart', false);
        }
    }

    public function test_dashboard_json_returns_role_appropriate_payload(): void
    {
        $this->item(['quantity_available' => 1, 'quantity_total' => 10, 'low_stock_threshold' => 2]);
        $this->borrowRequest($this->borrower, BorrowRequest::STATUS_PENDING, 'OWN-1');

        $response = $this->actingAsReady($this->staff)->getJson(route('dashboard.data'));

        $response->assertOk()
            ->assertJsonStructure(['role', 'filters', 'cards', 'charts', 'activities', 'health', 'quick_actions'])
            ->assertJsonPath('role', 'staff');

        $keys = collect($response->json('cards'))->pluck('key');
        $this->assertTrue($keys->contains('pending_borrow_requests'));
        $this->assertFalse($keys->contains('total_users'));
    }

    public function test_borrower_dashboard_only_counts_own_requests(): void
    {
        $other = $this->userWithRole(Role::BORROWER);
        $own = $this->borrowRequest($this->borrower, BorrowRequest::STATUS_PENDING, 'OWN-2');
        $otherRequest = $this->borrowRequest($other, BorrowRequest::STATUS_PENDING, 'OTHER-1');

        $response = $this->actingAsReady($this->borrower)->getJson(route('dashboard.data'));

        $this->assertSame('borrower', $response->json('role'));
        $this->assertSame(1, $this->cardValue($response->json('cards'), 'own_pending_requests'));
        $this->assertStringContainsString($own->request_no, json_encode($response->json('activities.borrow_requests')));
        $this->assertStringNotContainsString($otherRequest->request_no, json_encode($response->json('activities.borrow_requests')));
    }

    public function test_auditor_has_read_only_quick_actions(): void
    {
        $response = $this->actingAsReady($this->auditor)->getJson(route('dashboard.data'));
        $actions = collect($response->json('quick_actions'));

        $this->assertTrue($actions->contains('label', 'View Logs'));
        $this->assertFalse($actions->contains('label', 'Add Item'));
        $this->assertFalse($actions->contains('label', 'Create User'));
        $this->assertTrue($actions->every(fn (array $action) => $action['read_only'] === true));
    }

    public function test_date_filters_change_time_scoped_counts(): void
    {
        $old = $this->userWithRole(Role::BORROWER);
        $old->forceFill(['created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)])->save();
        $this->userWithRole(Role::BORROWER);

        $today = $this->actingAsReady($this->admin)->getJson(route('dashboard.data', ['period' => 'today']))->json('cards');
        $week = $this->actingAsReady($this->admin)->getJson(route('dashboard.data', ['period' => 'week']))->json('cards');

        $this->assertLessThan($this->cardValue($week, 'new_registrations'), $this->cardValue($today, 'new_registrations'));
    }

    public function test_inactive_user_cannot_access_dashboard_data(): void
    {
        $inactive = $this->userWithRole(Role::BORROWER, ['status' => User::STATUS_INACTIVE]);

        $this->actingAsReady($inactive)
            ->getJson(route('dashboard.data'))
            ->assertRedirect(route('login'));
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

    private function item(array $overrides = []): Item
    {
        return Item::create(array_merge([
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'asset_code' => 'DASH-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => 'Dashboard projector',
            'quantity_available' => 10,
            'quantity_total' => 10,
            'low_stock_threshold' => 2,
            'condition_status' => Item::CONDITION_GOOD,
            'availability_status' => Item::AVAILABILITY_AVAILABLE,
            'row_version' => 1,
        ], $overrides));
    }

    private function borrowRequest(User $borrower, string $status, string $requestNo): BorrowRequest
    {
        $request = BorrowRequest::create([
            'request_no' => $requestNo,
            'borrower_id' => $borrower->id,
            'purpose' => 'Dashboard proof',
            'status' => $status,
            'requested_at' => now(),
            'due_date' => now()->addDays(3),
            'row_version' => 1,
        ]);

        BorrowRequestItem::create([
            'borrow_request_id' => $request->id,
            'item_id' => $this->item(['asset_code' => $requestNo.'-ITEM'])->id,
            'quantity_requested' => 1,
            'quantity_released' => $status === BorrowRequest::STATUS_RELEASED ? 1 : 0,
            'condition_before' => Item::CONDITION_GOOD,
        ]);

        return $request;
    }

    private function cardValue(array $cards, string $key): int|string|null
    {
        return collect($cards)->firstWhere('key', $key)['value'] ?? null;
    }
}
