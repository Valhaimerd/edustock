<?php

namespace Tests\Feature\Inventory;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\Item;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryModuleTest extends TestCase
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

    public function test_admin_can_create_update_and_soft_delete_item(): void
    {
        $this->actingAsReady($this->admin)
            ->post(route('inventory.items.store'), $this->itemPayload(['asset_code' => 'INV-001']))
            ->assertRedirect();

        $item = Item::where('asset_code', 'INV-001')->firstOrFail();
        $this->assertSame(10, $item->quantity_available);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item_created']);

        $this->actingAsReady($this->admin)
            ->put(route('inventory.items.update', $item), $this->itemPayload([
                'asset_code' => 'INV-001',
                'name' => 'Updated Projector',
                'row_version' => $item->row_version,
            ]))
            ->assertRedirect();

        $this->assertSame(2, $item->fresh()->row_version);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item_updated']);

        $this->actingAsReady($this->admin)
            ->delete(route('inventory.items.destroy', $item), ['current_password' => 'Password123!'])
            ->assertRedirect();

        $this->assertSoftDeleted($item);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item_deleted']);
    }

    public function test_staff_can_manage_inventory_but_auditor_cannot_mutate(): void
    {
        $this->actingAsReady($this->staff)
            ->post(route('inventory.items.store'), $this->itemPayload(['asset_code' => 'STAFF-001']))
            ->assertRedirect();

        $this->actingAsReady($this->auditor)
            ->post(route('inventory.items.store'), $this->itemPayload(['asset_code' => 'AUD-001']))
            ->assertForbidden();
    }

    public function test_borrower_sees_only_available_items_and_cannot_manage(): void
    {
        Item::create($this->rawItem(['asset_code' => 'AV-001', 'availability_status' => Item::AVAILABILITY_AVAILABLE, 'quantity_available' => 4]));
        Item::create($this->rawItem(['asset_code' => 'UN-001', 'availability_status' => Item::AVAILABILITY_UNAVAILABLE, 'quantity_available' => 4]));

        $response = $this->actingAsReady($this->borrower)->get(route('inventory.items.index'));

        $response->assertOk();
        $response->assertSee('AV-001');
        $response->assertDontSee('UN-001');
        $this->actingAsReady($this->borrower)->get(route('inventory.items.create'))->assertForbidden();
    }

    public function test_item_validation_rejects_duplicate_asset_code_and_negative_quantity(): void
    {
        Item::create($this->rawItem(['asset_code' => 'DUP-001']));

        $this->actingAsReady($this->admin)
            ->post(route('inventory.items.store'), $this->itemPayload(['asset_code' => 'DUP-001', 'quantity' => -1]))
            ->assertSessionHasErrors(['asset_code', 'quantity']);
    }

    public function test_low_stock_sets_status_and_notifies_admin_and_staff(): void
    {
        $this->actingAsReady($this->admin)
            ->post(route('inventory.items.store'), $this->itemPayload([
                'asset_code' => 'LOW-001',
                'quantity' => 1,
                'low_stock_threshold' => 2,
            ]))
            ->assertRedirect();

        $item = Item::where('asset_code', 'LOW-001')->firstOrFail();
        $this->assertSame(Item::AVAILABILITY_LOW_STOCK, $item->availability_status);
        $this->assertGreaterThanOrEqual(2, Notification::where('type', 'warning')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'low_stock_detected']);
    }

    public function test_stale_row_version_blocks_update_and_audits_conflict(): void
    {
        $item = Item::create($this->rawItem(['asset_code' => 'LOCK-001', 'row_version' => 3]));

        $this->actingAsReady($this->admin)
            ->put(route('inventory.items.update', $item), $this->itemPayload([
                'asset_code' => 'LOCK-001',
                'row_version' => 2,
            ]))
            ->assertSessionHasErrors('row_version');

        $this->assertSame(3, $item->fresh()->row_version);
        $this->assertDatabaseHas('audit_logs', ['action' => 'optimistic_lock_conflict']);
    }

    public function test_stock_adjustment_updates_quantity_and_prevents_negative_quantity(): void
    {
        $item = Item::create($this->rawItem(['asset_code' => 'STK-001', 'quantity_available' => 5, 'quantity_total' => 5]));

        $this->actingAsReady($this->staff)
            ->post(route('inventory.items.stock-adjustment.store', $item), [
                'movement_type' => StockMovement::TYPE_IN,
                'quantity_changed' => 3,
                'remarks' => 'Additional stock',
            ])
            ->assertRedirect();

        $this->assertSame(8, $item->fresh()->quantity_available);
        $this->assertDatabaseHas('stock_movements', ['item_id' => $item->id, 'quantity_after' => 8]);

        $this->actingAsReady($this->staff)
            ->post(route('inventory.items.stock-adjustment.store', $item), [
                'movement_type' => StockMovement::TYPE_OUT,
                'quantity_changed' => 99,
                'remarks' => 'Invalid out',
            ])
            ->assertSessionHasErrors('quantity_changed');
    }

    public function test_image_upload_creates_record_and_audit_log(): void
    {
        Storage::fake('public');
        $item = Item::create($this->rawItem(['asset_code' => 'IMG-001']));

        $this->actingAsReady($this->admin)
            ->post(route('inventory.items.images.store', $item), [
                'image' => UploadedFile::fake()->image('item.jpg', 100, 100),
                'is_primary' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('item_images', ['item_id' => $item->id, 'is_primary' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item_image_uploaded']);
    }

    public function test_item_detail_displays_reusable_audit_trail_panel(): void
    {
        $item = Item::create($this->rawItem(['asset_code' => 'AUDIT-PANEL-001']));
        AuditLog::create([
            'user_id' => $this->admin->id,
            'module' => 'inventory',
            'action' => 'item_updated',
            'auditable_type' => Item::class,
            'auditable_id' => $item->id,
            'severity' => AuditLog::SEVERITY_INFO,
        ]);

        $this->actingAsReady($this->admin)
            ->get(route('inventory.items.show', $item))
            ->assertOk()
            ->assertSee('Audit Trail')
            ->assertSee('Item updated');
    }

    public function test_trash_restore_and_export_work_for_admin(): void
    {
        $item = Item::create($this->rawItem(['asset_code' => 'TR-001']));
        $item->delete();

        $this->actingAsReady($this->admin)
            ->post(route('inventory.items.restore', $item->id))
            ->assertRedirect();
        $this->assertNotSoftDeleted($item->fresh());

        $this->actingAsReady($this->admin)
            ->get(route('inventory.items.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertSame(1, ExportLog::where('module', 'inventory')->count());
    }

    public function test_sensitive_inventory_deletes_require_current_password(): void
    {
        $item = Item::create($this->rawItem(['asset_code' => 'PWD-001']));

        $this->actingAsReady($this->admin)
            ->delete(route('inventory.items.destroy', $item), ['current_password' => 'wrong-password'])
            ->assertSessionHasErrors('current_password');

        $this->assertNotSoftDeleted($item->fresh());
        $this->assertDatabaseHas('audit_logs', ['action' => 'sensitive_action_password_failed']);

        $this->actingAsReady($this->admin)
            ->post(route('inventory.items.bulk'), [
                'action' => 'soft_delete',
                'item_ids' => [$item->id],
                'current_password' => 'Password123!',
            ])
            ->assertRedirect();

        $this->assertSoftDeleted($item->fresh());
    }

    public function test_category_and_location_crud_and_restore(): void
    {
        $this->actingAsReady($this->admin)
            ->post(route('inventory.categories.store'), ['name' => 'Sports', 'code' => 'sports', 'status' => 'active'])
            ->assertRedirect();
        $category = Category::where('code', 'sports')->firstOrFail();
        $this->actingAsReady($this->admin)->delete(route('inventory.categories.destroy', $category))->assertRedirect();
        $this->actingAsReady($this->admin)->post(route('inventory.categories.restore', $category->id))->assertRedirect();
        $this->assertNotSoftDeleted($category->fresh());

        $this->actingAsReady($this->admin)
            ->post(route('inventory.locations.store'), ['name' => 'Library Storage', 'status' => 'active'])
            ->assertRedirect();
        $location = Location::where('name', 'Library Storage')->firstOrFail();
        $this->actingAsReady($this->admin)->delete(route('inventory.locations.destroy', $location))->assertRedirect();
        $this->actingAsReady($this->admin)->post(route('inventory.locations.restore', $location->id))->assertRedirect();
        $this->assertNotSoftDeleted($location->fresh());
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function itemPayload(array $overrides = []): array
    {
        return array_merge([
            'asset_code' => 'ASSET-'.fake()->unique()->numberBetween(1000, 9999),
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
     * @return array<string, mixed>
     */
    private function rawItem(array $overrides = []): array
    {
        $payload = $this->itemPayload($overrides);
        $payload['quantity_available'] = $payload['quantity_available'] ?? $payload['quantity'];
        $payload['quantity_total'] = $payload['quantity_total'] ?? $payload['quantity'];
        unset($payload['quantity']);

        return $payload;
    }
}
