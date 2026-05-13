<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\ImportBatch;
use App\Models\Item;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $borrower;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        Mail::fake();

        $this->admin = $this->userWithRole(Role::ADMIN);
        $this->borrower = $this->userWithRole(Role::BORROWER);
        Category::create(['name' => 'Electronics', 'code' => 'electronics', 'status' => 'active']);
        Location::create(['name' => 'ICT Lab', 'status' => 'active']);
    }

    public function test_inventory_import_template_downloads(): void
    {
        $this->actingAsReady($this->admin)
            ->get(route('inventory.import.template'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_invalid_preview_shows_row_errors_and_does_not_write_items(): void
    {
        Item::create($this->rawItem(['asset_code' => 'DUP-001']));
        $file = $this->csvUpload(<<<CSV
asset_code,name,category,location,quantity,unit,low_stock_threshold,condition_status,availability_status,description,brand,model,serial_number,purchase_date,purchase_cost
DUP-001,Duplicate Projector,Electronics,ICT Lab,2,pcs,1,good,available,,,,,,
BAD-001,,Missing,Nowhere,-1,pcs,1,good,available,,,,,,
CSV);

        $this->actingAsReady($this->admin)
            ->post(route('inventory.import.preview'), ['file' => $file])
            ->assertRedirect(route('inventory.import.index'));

        $response = $this->actingAsReady($this->admin)->get(route('inventory.import.index'));
        $response->assertOk();
        $response->assertSee('asset_code already exists');
        $response->assertSee('category was not found');
        $this->assertSame(1, Item::count());
    }

    public function test_valid_import_commit_creates_items_batch_audit_and_notification(): void
    {
        $file = $this->csvUpload(<<<CSV
asset_code,name,category,location,quantity,unit,low_stock_threshold,condition_status,availability_status,description,brand,model,serial_number,purchase_date,purchase_cost
IMP-001,Imported Projector,Electronics,ICT Lab,4,pcs,1,good,available,Imported item,Epson,X1,SN-IMP-001,2026-01-01,1200.00
CSV);

        $this->actingAsReady($this->admin)
            ->post(route('inventory.import.preview'), ['file' => $file])
            ->assertRedirect();

        $this->actingAsReady($this->admin)
            ->post(route('inventory.import.commit'))
            ->assertRedirect(route('inventory.import.index'));

        $this->assertDatabaseHas('items', ['asset_code' => 'IMP-001']);
        $this->assertDatabaseHas('import_batches', [
            'import_type' => 'items',
            'success_count' => 1,
            'failure_count' => 0,
            'status' => ImportBatch::STATUS_COMPLETED,
        ]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'import', 'action' => 'inventory_import_committed']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->admin->id, 'title' => 'Inventory import completed']);
        $this->assertSame(1, Notification::where('title', 'Inventory import completed')->count());
    }

    public function test_failed_row_error_report_downloads_after_commit(): void
    {
        $file = $this->csvUpload(<<<CSV
asset_code,name,category,location,quantity,unit,low_stock_threshold,condition_status,availability_status,description,brand,model,serial_number,purchase_date,purchase_cost
IMP-OK,Imported Projector,Electronics,ICT Lab,4,pcs,1,good,available,Imported item,Epson,X1,SN-IMP-OK,2026-01-01,1200.00
IMP-BAD,Bad Projector,Electronics,ICT Lab,4,pcs,1,broken,available,,,,,,
CSV);

        $this->actingAsReady($this->admin)
            ->post(route('inventory.import.preview'), ['file' => $file])
            ->assertRedirect();
        $this->actingAsReady($this->admin)
            ->post(route('inventory.import.commit'))
            ->assertRedirect();

        $batch = ImportBatch::latest()->firstOrFail();
        $this->assertSame(1, $batch->success_count);
        $this->assertSame(1, $batch->failure_count);
        $this->assertNotNull($batch->error_report_path);

        $this->actingAsReady($this->admin)
            ->get(route('inventory.import.errors', $batch))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_borrower_cannot_access_inventory_import(): void
    {
        $this->actingAsReady($this->borrower)
            ->get(route('inventory.import.index'))
            ->assertForbidden();
    }

    private function csvUpload(string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'edustock-import-');
        file_put_contents($path, $contents);

        return new UploadedFile($path, 'items.csv', 'text/csv', null, true);
    }

    private function rawItem(array $overrides = []): array
    {
        $category = Category::firstOrFail();
        $location = Location::firstOrFail();

        return array_merge([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_code' => 'ITEM-001',
            'name' => 'Existing Item',
            'quantity_available' => 1,
            'quantity_total' => 1,
            'low_stock_threshold' => 1,
            'unit' => 'pcs',
            'condition_status' => Item::CONDITION_GOOD,
            'availability_status' => Item::AVAILABILITY_AVAILABLE,
            'row_version' => 1,
        ], $overrides);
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
