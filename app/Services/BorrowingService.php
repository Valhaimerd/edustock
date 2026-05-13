<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestItem;
use App\Models\Item;
use App\Models\Notification;
use App\Models\ReturnRecord;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorrowingService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
        private readonly InventoryService $inventoryService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitRequest(array $data, User $borrower, Request $httpRequest): BorrowRequest
    {
        return DB::transaction(function () use ($data, $borrower, $httpRequest) {
            $borrowRequest = BorrowRequest::create([
                'request_no' => $this->nextRequestNumber(),
                'borrower_id' => $borrower->id,
                'purpose' => $data['purpose'],
                'status' => BorrowRequest::STATUS_PENDING,
                'requested_at' => $data['requested_at'],
                'due_date' => $data['due_date'],
                'staff_remarks' => $data['remarks'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $item = Item::whereKey($line['item_id'])->lockForUpdate()->firstOrFail();

                BorrowRequestItem::create([
                    'borrow_request_id' => $borrowRequest->id,
                    'item_id' => $item->id,
                    'quantity_requested' => (int) $line['quantity'],
                    'quantity_released' => 0,
                    'condition_before' => $item->condition_status,
                ]);
            }

            $borrowRequest->load(['borrower', 'items.item']);
            $this->auditService->record('borrowing', 'request_submitted', $borrower, $borrowRequest, newValues: $borrowRequest->toArray(), request: $httpRequest);
            $this->notificationService->notifyRoleCodes(
                [Role::ADMIN, Role::INVENTORY_STAFF],
                Notification::TYPE_SYSTEM,
                'Borrow request submitted',
                "{$borrower->name} submitted {$borrowRequest->request_no}.",
                ['borrow_request_id' => $borrowRequest->id, 'request_no' => $borrowRequest->request_no]
            );

            return $borrowRequest;
        });
    }

    public function approve(BorrowRequest $borrowRequest, User $actor, int $rowVersion, ?string $remarks, Request $httpRequest): bool
    {
        return $this->transition($borrowRequest, $actor, $rowVersion, $httpRequest, function (BorrowRequest $locked) use ($actor, $remarks) {
            if ($locked->status !== BorrowRequest::STATUS_PENDING) {
                return false;
            }

            $old = $locked->toArray();
            $locked->update([
                'status' => BorrowRequest::STATUS_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'staff_remarks' => $remarks,
                'row_version' => $locked->row_version + 1,
            ]);
            $locked->refresh();

            $this->notifyBorrower($locked, Notification::TYPE_SYSTEM, 'Borrow request approved', "{$locked->request_no} has been approved.");
            $this->auditService->record('borrowing', 'request_approved', $actor, $locked, $old, $locked->toArray(), request: request());

            return true;
        });
    }

    public function reject(BorrowRequest $borrowRequest, User $actor, int $rowVersion, string $reason, Request $httpRequest): bool
    {
        return $this->transition($borrowRequest, $actor, $rowVersion, $httpRequest, function (BorrowRequest $locked) use ($actor, $reason) {
            if ($locked->status !== BorrowRequest::STATUS_PENDING) {
                return false;
            }

            $old = $locked->toArray();
            $locked->update([
                'status' => BorrowRequest::STATUS_REJECTED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'closed_at' => now(),
                'staff_remarks' => $reason,
                'row_version' => $locked->row_version + 1,
            ]);
            $locked->refresh();

            $this->notifyBorrower($locked, Notification::TYPE_SYSTEM, 'Borrow request rejected', "{$locked->request_no} was rejected: {$reason}");
            $this->auditService->record('borrowing', 'request_rejected', $actor, $locked, $old, $locked->toArray(), request: request());

            return true;
        });
    }

    public function release(BorrowRequest $borrowRequest, User $actor, int $rowVersion, ?string $remarks, Request $httpRequest): bool
    {
        return $this->transition($borrowRequest, $actor, $rowVersion, $httpRequest, function (BorrowRequest $locked) use ($actor, $remarks) {
            if (! $locked->isReleasable()) {
                return false;
            }

            $old = $locked->toArray();
            $locked->load('items.item');

            foreach ($locked->items as $line) {
                $item = Item::whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                if ($item->quantity_available < $line->quantity_requested) {
                    throw new \InvalidArgumentException("Insufficient available quantity for {$item->name}.");
                }

                $this->inventoryService->recordStockMovement(
                    $item,
                    $actor,
                    StockMovement::TYPE_RELEASE,
                    abs((int) $line->quantity_requested),
                    "Released for {$locked->request_no}.",
                    request(),
                    'stock_released_for_borrowing',
                    BorrowRequest::class,
                    $locked->id
                );

                $line->update([
                    'quantity_released' => $line->quantity_requested,
                    'condition_before' => $item->condition_status,
                ]);
            }

            $locked->update([
                'status' => BorrowRequest::STATUS_RELEASED,
                'released_at' => now(),
                'staff_remarks' => $remarks ?? $locked->staff_remarks,
                'row_version' => $locked->row_version + 1,
            ]);
            $locked->refresh();

            $this->notifyBorrower($locked, Notification::TYPE_SYSTEM, 'Borrow request released', "{$locked->request_no} has been released.");
            $this->auditService->record('borrowing', 'request_released', $actor, $locked, $old, $locked->toArray(), request: request());

            return true;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordReturn(BorrowRequestItem $line, array $data, User $actor, Request $httpRequest): ReturnRecord
    {
        return DB::transaction(function () use ($line, $data, $actor, $httpRequest) {
            $lockedLine = BorrowRequestItem::whereKey($line->id)->lockForUpdate()->firstOrFail();
            $borrowRequest = BorrowRequest::whereKey($lockedLine->borrow_request_id)->lockForUpdate()->firstOrFail();

            if (! $borrowRequest->isReturnable()) {
                throw new \InvalidArgumentException('This request is not returnable.');
            }

            $remaining = $lockedLine->remainingReturnQuantity();
            $quantity = (int) $data['quantity_returned'];
            if ($quantity < 1 || $quantity > $remaining) {
                throw new \InvalidArgumentException("Returned quantity must be between 1 and {$remaining}.");
            }

            $returnRecord = ReturnRecord::create([
                'borrow_request_item_id' => $lockedLine->id,
                'received_by' => $actor->id,
                'quantity_returned' => $quantity,
                'return_condition' => $data['return_condition'],
                'returned_at' => now(),
                'remarks' => $data['remarks'] ?? null,
            ]);

            $item = Item::whereKey($lockedLine->item_id)->lockForUpdate()->firstOrFail();
            $movementType = match ($returnRecord->return_condition) {
                ReturnRecord::CONDITION_DAMAGED => StockMovement::TYPE_DAMAGE,
                ReturnRecord::CONDITION_LOST => StockMovement::TYPE_LOST,
                default => StockMovement::TYPE_RETURN,
            };

            if ($movementType === StockMovement::TYPE_RETURN) {
                $this->inventoryService->recordStockMovement(
                    $item,
                    $actor,
                    $movementType,
                    $quantity,
                    "Return for {$borrowRequest->request_no}: {$returnRecord->return_condition}.",
                    $httpRequest,
                    'borrowed_item_returned',
                    ReturnRecord::class,
                    $returnRecord->id
                );
            } else {
                $movement = StockMovement::create([
                    'item_id' => $item->id,
                    'user_id' => $actor->id,
                    'reference_type' => ReturnRecord::class,
                    'reference_id' => $returnRecord->id,
                    'movement_type' => $movementType,
                    'quantity_before' => $item->quantity_available,
                    'quantity_changed' => 0,
                    'quantity_after' => $item->quantity_available,
                    'remarks' => "Accountability record for {$borrowRequest->request_no}: {$returnRecord->return_condition}.",
                ]);
                $this->auditService->record('inventory', $movementType === StockMovement::TYPE_DAMAGE ? 'borrowed_item_damaged' : 'borrowed_item_lost', $actor, $movement, newValues: $movement->toArray(), request: $httpRequest);
            }

            $lockedLine->update(['condition_after' => $this->lineConditionAfter($lockedLine)]);
            $old = $borrowRequest->toArray();
            $borrowRequest->update([
                'status' => $this->aggregateStatus($borrowRequest),
                'closed_at' => $this->allReleasedQuantityReturned($borrowRequest) ? now() : null,
                'row_version' => $borrowRequest->row_version + 1,
            ]);
            $borrowRequest->refresh();

            $this->notifyBorrower($borrowRequest, Notification::TYPE_SYSTEM, 'Borrowed item returned', "A return was recorded for {$borrowRequest->request_no}.");
            if (in_array($returnRecord->return_condition, [ReturnRecord::CONDITION_DAMAGED, ReturnRecord::CONDITION_LOST], true)) {
                $this->notificationService->notifyRoleCodes(
                    [Role::ADMIN, Role::INVENTORY_STAFF],
                    Notification::TYPE_WARNING,
                    'Damaged or lost borrowed item',
                    "{$borrowRequest->request_no} includes a {$returnRecord->return_condition} return.",
                    ['borrow_request_id' => $borrowRequest->id, 'return_record_id' => $returnRecord->id]
                );
            }

            $this->auditService->record('borrowing', 'return_recorded', $actor, $returnRecord, newValues: $returnRecord->toArray(), metadata: [
                'request_status_before' => $old['status'],
                'request_status_after' => $borrowRequest->status,
            ], request: $httpRequest);

            return $returnRecord;
        });
    }

    public function cancel(BorrowRequest $borrowRequest, User $actor, int $rowVersion, ?string $remarks, Request $httpRequest): bool
    {
        return $this->transition($borrowRequest, $actor, $rowVersion, $httpRequest, function (BorrowRequest $locked) use ($actor, $remarks) {
            $isBorrower = $actor->id === $locked->borrower_id;
            if (($isBorrower && ! $locked->isBorrowerCancellable()) || (! $isBorrower && ! $locked->isStaffCancellable())) {
                return false;
            }

            $old = $locked->toArray();
            $locked->update([
                'status' => BorrowRequest::STATUS_CANCELLED,
                'closed_at' => now(),
                'staff_remarks' => $remarks ?? $locked->staff_remarks,
                'row_version' => $locked->row_version + 1,
            ]);
            $locked->refresh();

            $this->notifyBorrower($locked, Notification::TYPE_SYSTEM, 'Borrow request cancelled', "{$locked->request_no} has been cancelled.");
            $this->auditService->record('borrowing', 'request_cancelled', $actor, $locked, $old, $locked->toArray(), request: request());

            return true;
        });
    }

    public function markOverdueRequests(?Request $httpRequest = null): int
    {
        $count = 0;
        BorrowRequest::query()
            ->whereIn('status', [BorrowRequest::STATUS_RELEASED, BorrowRequest::STATUS_PARTIALLY_RETURNED])
            ->where('due_date', '<', now())
            ->orderBy('id')
            ->chunkById(50, function ($requests) use (&$count, $httpRequest) {
                foreach ($requests as $request) {
                    DB::transaction(function () use ($request, &$count, $httpRequest) {
                        $locked = BorrowRequest::whereKey($request->id)->lockForUpdate()->first();
                        if (! $locked || ! $locked->isOverdueEligible()) {
                            return;
                        }

                        $old = $locked->toArray();
                        $locked->update([
                            'status' => BorrowRequest::STATUS_OVERDUE,
                            'row_version' => $locked->row_version + 1,
                        ]);
                        $locked->refresh();
                        $count++;

                        $this->notifyBorrower($locked, Notification::TYPE_REMINDER, 'Borrow request overdue', "{$locked->request_no} is now overdue.");
                        $this->notificationService->notifyRoleCodes(
                            [Role::ADMIN, Role::INVENTORY_STAFF],
                            Notification::TYPE_WARNING,
                            'Borrow request overdue',
                            "{$locked->request_no} is overdue.",
                            ['borrow_request_id' => $locked->id]
                        );
                        $this->auditService->record('borrowing', 'request_marked_overdue', null, $locked, $old, $locked->toArray(), severity: AuditLog::SEVERITY_WARNING, request: $httpRequest);
                    });
                }
            });

        return $count;
    }

    public function filteredOwnQuery(Request $request, User $borrower): Builder
    {
        return $this->baseFilteredQuery($request)
            ->where('borrower_id', $borrower->id);
    }

    public function filteredOperationalQuery(Request $request): Builder
    {
        return $this->baseFilteredQuery($request);
    }

    /**
     * @return array<int, string>
     */
    public function statuses(): array
    {
        return BorrowRequest::STATUSES;
    }

    public function normalizeLegacyStatuses(): int
    {
        return BorrowRequest::where('status', BorrowRequest::STATUS_DAMAGED_LOST)->update(['status' => BorrowRequest::STATUS_DAMAGED]);
    }

    /**
     * @param  callable(BorrowRequest): bool  $callback
     */
    private function transition(BorrowRequest $borrowRequest, User $actor, int $rowVersion, Request $httpRequest, callable $callback): bool
    {
        return DB::transaction(function () use ($borrowRequest, $actor, $rowVersion, $httpRequest, $callback) {
            $locked = BorrowRequest::whereKey($borrowRequest->id)->lockForUpdate()->firstOrFail();
            if ($locked->row_version !== $rowVersion) {
                $this->auditService->record('borrowing', 'optimistic_lock_conflict', $actor, $locked, metadata: [
                    'submitted_row_version' => $rowVersion,
                    'current_row_version' => $locked->row_version,
                ], severity: AuditLog::SEVERITY_WARNING, request: $httpRequest);

                return false;
            }

            return $callback($locked);
        });
    }

    private function nextRequestNumber(): string
    {
        do {
            $number = 'BR-'.now()->format('Y').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (BorrowRequest::where('request_no', $number)->exists());

        return $number;
    }

    private function notifyBorrower(BorrowRequest $borrowRequest, string $type, string $title, string $message): void
    {
        $borrowRequest->loadMissing('borrower');
        if ($borrowRequest->borrower) {
            $this->notificationService->createForUser($borrowRequest->borrower, $type, $title, $message, [
                'borrow_request_id' => $borrowRequest->id,
                'request_no' => $borrowRequest->request_no,
                'status' => $borrowRequest->status,
            ]);
        }
    }

    private function lineConditionAfter(BorrowRequestItem $line): ?string
    {
        $conditions = $line->returnRecords()->pluck('return_condition')->all();
        if (in_array(ReturnRecord::CONDITION_LOST, $conditions, true)) {
            return ReturnRecord::CONDITION_LOST;
        }
        if (in_array(ReturnRecord::CONDITION_DAMAGED, $conditions, true)) {
            return ReturnRecord::CONDITION_DAMAGED;
        }
        if (in_array(ReturnRecord::CONDITION_INCOMPLETE, $conditions, true)) {
            return ReturnRecord::CONDITION_INCOMPLETE;
        }

        return ReturnRecord::CONDITION_GOOD;
    }

    private function aggregateStatus(BorrowRequest $borrowRequest): string
    {
        $borrowRequest->load('items.returnRecords');
        $conditions = $borrowRequest->items->flatMap->returnRecords->pluck('return_condition')->all();

        if ($borrowRequest->items->contains(fn (BorrowRequestItem $line) => $line->hasOutstandingRelease())) {
            return BorrowRequest::STATUS_PARTIALLY_RETURNED;
        }
        if (in_array(ReturnRecord::CONDITION_LOST, $conditions, true)) {
            return BorrowRequest::STATUS_LOST;
        }
        if (in_array(ReturnRecord::CONDITION_DAMAGED, $conditions, true)) {
            return BorrowRequest::STATUS_DAMAGED;
        }

        return BorrowRequest::STATUS_RETURNED;
    }

    private function allReleasedQuantityReturned(BorrowRequest $borrowRequest): bool
    {
        $borrowRequest->load('items.returnRecords');

        return $borrowRequest->items->every(fn (BorrowRequestItem $line) => ! $line->hasOutstandingRelease());
    }

    private function baseFilteredQuery(Request $request): Builder
    {
        $sort = in_array($request->query('sort'), ['request_no', 'status', 'requested_at', 'due_date', 'created_at'], true)
            ? $request->query('sort')
            : 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        return BorrowRequest::query()
            ->with(['borrower', 'approver', 'items.item.category', 'items.returnRecords'])
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function (Builder $query) use ($search) {
                    $query->where('request_no', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%")
                        ->orWhereHas('borrower', fn (Builder $query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('items.item', fn (Builder $query) => $query->where('name', 'like', "%{$search}%")->orWhere('asset_code', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('request_search'), fn (Builder $query) => $query->where('request_no', 'like', '%'.$request->string('request_search')->toString().'%'))
            ->when($request->filled('borrower_search'), fn (Builder $query) => $query->whereHas('borrower', fn (Builder $borrower) => $borrower->where('name', 'like', '%'.$request->string('borrower_search')->toString().'%')->orWhere('email', 'like', '%'.$request->string('borrower_search')->toString().'%')))
            ->when($request->filled('item_search'), fn (Builder $query) => $query->whereHas('items.item', fn (Builder $item) => $item->where('name', 'like', '%'.$request->string('item_search')->toString().'%')->orWhere('asset_code', 'like', '%'.$request->string('item_search')->toString().'%')))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->when($request->filled('borrower_id'), fn (Builder $query) => $query->where('borrower_id', $request->integer('borrower_id')))
            ->when($request->filled('item_id'), fn (Builder $query) => $query->whereHas('items', fn (Builder $query) => $query->where('item_id', $request->integer('item_id'))))
            ->when($request->filled('category_id'), fn (Builder $query) => $query->whereHas('items.item', fn (Builder $query) => $query->where('category_id', $request->integer('category_id'))))
            ->when($request->filled('date_from'), fn (Builder $query) => $query->whereDate('requested_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn (Builder $query) => $query->whereDate('requested_at', '<=', $request->query('date_to')))
            ->orderBy($sort, $direction);
    }
}
