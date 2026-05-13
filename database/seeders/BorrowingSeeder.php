<?php

namespace Database\Seeders;

use App\Models\AccessLog;
use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\Item;
use App\Models\Notification;
use App\Models\ReturnRecord;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class BorrowingSeeder extends Seeder
{
    public function run(): void
    {
        // Demo borrowing records intentionally cover every required workflow status for dashboard and QA proof.
        $borrower = User::where('email', 'borrower@edustock.local')->firstOrFail();
        $staff = User::where('email', 'staff@edustock.local')->firstOrFail();
        $admin = User::where('email', 'admin@edustock.local')->firstOrFail();
        $items = Item::orderBy('asset_code')->take(8)->get()->values();

        $examples = [
            ['BR-2026-0001', BorrowRequest::STATUS_PENDING, 0, null, 'Pending projector request for classroom presentation.'],
            ['BR-2026-0002', BorrowRequest::STATUS_APPROVED, 1, $staff->id, 'Approved laptop request for faculty training.'],
            ['BR-2026-0003', BorrowRequest::STATUS_REJECTED, 2, $staff->id, 'Rejected duplicate equipment request.'],
            ['BR-2026-0004', BorrowRequest::STATUS_RELEASED, 3, $staff->id, 'Released tablets for library activity.'],
            ['BR-2026-0005', BorrowRequest::STATUS_RETURNED, 4, $staff->id, 'Returned microscope request.'],
            ['BR-2026-0006', BorrowRequest::STATUS_OVERDUE, 5, $staff->id, 'Overdue beaker set request.'],
            ['BR-2026-0007', BorrowRequest::STATUS_DAMAGED, 6, $admin->id, 'Returned with damaged outcome.'],
            ['BR-2026-0008', BorrowRequest::STATUS_LOST, 7, $admin->id, 'Returned with lost item outcome.'],
        ];

        foreach ($examples as [$requestNo, $status, $itemIndex, $approvedBy, $purpose]) {
            $request = BorrowRequest::updateOrCreate(
                ['request_no' => $requestNo],
                [
                    'borrower_id' => $borrower->id,
                    'approved_by' => $approvedBy,
                    'purpose' => $purpose,
                    'status' => $status,
                    'requested_at' => now()->subDays(10 - $itemIndex),
                    'due_date' => $status === BorrowRequest::STATUS_OVERDUE ? now()->subDays(2) : now()->addDays(5 + $itemIndex),
                    'approved_at' => $approvedBy ? now()->subDays(9 - $itemIndex) : null,
                    'released_at' => in_array($status, [BorrowRequest::STATUS_RELEASED, BorrowRequest::STATUS_RETURNED, BorrowRequest::STATUS_OVERDUE, BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST], true) ? now()->subDays(8 - $itemIndex) : null,
                    'closed_at' => in_array($status, [BorrowRequest::STATUS_RETURNED, BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST], true) ? now()->subDays(1) : null,
                    'staff_remarks' => "Seeded {$status} borrowing example.",
                    'row_version' => 1,
                ]
            );

            $item = $items[$itemIndex];
            $requestItem = BorrowRequestItem::updateOrCreate(
                ['borrow_request_id' => $request->id, 'item_id' => $item->id],
                [
                    'quantity_requested' => 1,
                    'quantity_released' => in_array($status, [BorrowRequest::STATUS_RELEASED, BorrowRequest::STATUS_RETURNED, BorrowRequest::STATUS_OVERDUE, BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST], true) ? 1 : 0,
                    'condition_before' => 'good',
                    'condition_after' => $status === BorrowRequest::STATUS_DAMAGED ? 'damaged' : ($status === BorrowRequest::STATUS_LOST ? 'lost' : null),
                ]
            );

            if (in_array($status, [BorrowRequest::STATUS_RETURNED, BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST], true)) {
                ReturnRecord::updateOrCreate(
                    ['borrow_request_item_id' => $requestItem->id],
                    [
                        'received_by' => $staff->id,
                        'quantity_returned' => 1,
                        'return_condition' => $status === BorrowRequest::STATUS_DAMAGED ? ReturnRecord::CONDITION_DAMAGED : ($status === BorrowRequest::STATUS_LOST ? ReturnRecord::CONDITION_LOST : ReturnRecord::CONDITION_GOOD),
                        'returned_at' => now()->subDay(),
                        'remarks' => $status === BorrowRequest::STATUS_DAMAGED ? 'Demo return with damaged tagging.' : ($status === BorrowRequest::STATUS_LOST ? 'Demo return with lost item tagging.' : 'Demo successful return.'),
                    ]
                );
            }

            if (in_array($status, [BorrowRequest::STATUS_RELEASED, BorrowRequest::STATUS_RETURNED, BorrowRequest::STATUS_OVERDUE, BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST], true)) {
                StockMovement::create([
                    'item_id' => $item->id,
                    'user_id' => $staff->id,
                    'reference_type' => BorrowRequest::class,
                    'reference_id' => $request->id,
                    'movement_type' => StockMovement::TYPE_RELEASE,
                    'quantity_before' => $item->quantity_available,
                    'quantity_changed' => -1,
                    'quantity_after' => max(0, $item->quantity_available - 1),
                    'remarks' => "Seeded stock release for {$requestNo}.",
                ]);
            }

            Notification::create([
                'user_id' => $borrower->id,
                'type' => in_array($status, [BorrowRequest::STATUS_OVERDUE, BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST], true) ? Notification::TYPE_WARNING : Notification::TYPE_SYSTEM,
                'title' => "Borrow request {$status}",
                'message' => "Demo notification for {$requestNo}.",
                'delivery_channel' => 'in_app',
                'sent_at' => now(),
                'metadata_json' => ['request_no' => $requestNo, 'status' => $status],
            ]);

            AuditLog::create([
                'user_id' => $approvedBy ?? $borrower->id,
                'module' => 'borrowing',
                'action' => $status,
                'auditable_type' => BorrowRequest::class,
                'auditable_id' => $request->id,
                'old_values_json' => ['status' => 'draft'],
                'new_values_json' => ['status' => $status],
                'metadata_json' => ['request_no' => $requestNo],
                'ip_address' => '127.0.0.1',
                'severity' => in_array($status, [BorrowRequest::STATUS_OVERDUE, BorrowRequest::STATUS_DAMAGED, BorrowRequest::STATUS_LOST], true) ? AuditLog::SEVERITY_WARNING : AuditLog::SEVERITY_INFO,
            ]);
        }

        AccessLog::create([
            'user_id' => $admin->id,
            'route_name' => 'dashboard',
            'module' => 'dashboard',
            'ip_address' => '127.0.0.1',
            'status_code' => 200,
        ]);
    }
}
