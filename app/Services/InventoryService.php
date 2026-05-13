<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, \Illuminate\Http\UploadedFile>  $images
     */
    public function createItem(array $data, User $actor, Request $request, array $images = []): Item
    {
        return DB::transaction(function () use ($data, $actor, $request, $images) {
            $quantity = (int) $data['quantity'];
            $data = $this->itemPayload($data);
            $data['quantity_available'] = $quantity;
            $data['quantity_total'] = $quantity;
            $data['availability_status'] = $this->normalizedAvailability($quantity, (int) $data['low_stock_threshold'], $data['availability_status']);

            $item = Item::create($data);

            $this->auditService->record('inventory', 'item_created', $actor, $item, newValues: $item->toArray(), request: $request);

            if ($quantity > 0) {
                $movement = StockMovement::create([
                    'item_id' => $item->id,
                    'user_id' => $actor->id,
                    'movement_type' => StockMovement::TYPE_IN,
                    'quantity_before' => 0,
                    'quantity_changed' => $quantity,
                    'quantity_after' => $quantity,
                    'remarks' => 'Opening stock from item creation.',
                ]);
                $this->auditService->record('inventory', 'stock_added', $actor, $movement, newValues: $movement->toArray(), request: $request);
            }

            foreach ($images as $image) {
                $this->storeImage($item, $image, $actor, $request, $item->images()->count() === 0);
            }

            $this->maybeNotifyLowStock($item, $actor, $request, false);

            return $item;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(Item $item, array $data, User $actor, Request $request): bool
    {
        if ((int) $data['row_version'] !== $item->row_version) {
            $this->auditService->record('inventory', 'optimistic_lock_conflict', $actor, $item, metadata: [
                'submitted_row_version' => $data['row_version'],
                'current_row_version' => $item->row_version,
            ], severity: AuditLog::SEVERITY_WARNING, request: $request);

            return false;
        }

        DB::transaction(function () use ($item, $data, $actor, $request) {
            $oldValues = $item->toArray();
            $wasLowStock = $item->availability_status === Item::AVAILABILITY_LOW_STOCK;
            $quantity = (int) $data['quantity'];
            $payload = $this->itemPayload($data);
            $payload['quantity_available'] = $quantity;
            $payload['quantity_total'] = max($quantity, $item->quantity_total);
            $payload['availability_status'] = $this->normalizedAvailability($quantity, (int) $payload['low_stock_threshold'], $payload['availability_status']);
            $payload['row_version'] = $item->row_version + 1;

            $item->update($payload);
            $item->refresh();

            $this->auditService->record('inventory', 'item_updated', $actor, $item, $oldValues, $item->toArray(), request: $request);
            $this->maybeNotifyLowStock($item, $actor, $request, $wasLowStock);
        });

        return true;
    }

    public function softDeleteItem(Item $item, User $actor, Request $request): void
    {
        $oldValues = $item->toArray();
        $item->delete();
        $this->auditService->record('inventory', 'item_deleted', $actor, $item, $oldValues, metadata: $this->impactSummary($item), request: $request);
    }

    public function restoreItem(Item $item, User $actor, Request $request): void
    {
        $item->restore();
        $item->update(['availability_status' => $this->normalizedAvailability($item->quantity_available, $item->low_stock_threshold, $item->availability_status)]);
        $this->auditService->record('inventory', 'item_restored', $actor, $item, newValues: $item->toArray(), request: $request);
    }

    public function recordStockMovement(
        Item $item,
        User $actor,
        string $type,
        int $quantityChanged,
        string $remarks,
        Request $request,
        ?string $auditAction = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): StockMovement
    {
        return DB::transaction(function () use ($item, $actor, $type, $quantityChanged, $remarks, $request, $auditAction, $referenceType, $referenceId) {
            $before = $item->quantity_available;
            $after = $this->movementAfter($before, $type, $quantityChanged);

            if ($after < 0) {
                throw new \InvalidArgumentException('Quantity cannot become negative.');
            }

            $wasLowStock = $item->availability_status === Item::AVAILABILITY_LOW_STOCK;
            $movement = StockMovement::create([
                'item_id' => $item->id,
                'user_id' => $actor->id,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'movement_type' => $type,
                'quantity_before' => $before,
                'quantity_changed' => $quantityChanged,
                'quantity_after' => $after,
                'remarks' => $remarks,
            ]);

            $item->update([
                'quantity_available' => $after,
                'quantity_total' => max($after, $item->quantity_total),
                'availability_status' => $this->normalizedAvailability($after, $item->low_stock_threshold, $item->availability_status),
                'row_version' => $item->row_version + 1,
            ]);
            $item->refresh();

            $this->auditService->record('inventory', $auditAction ?? $this->auditActionForMovement($type), $actor, $movement, newValues: $movement->toArray(), request: $request);
            $this->maybeNotifyLowStock($item, $actor, $request, $wasLowStock);

            return $movement;
        });
    }

    public function storeImage(Item $item, mixed $image, User $actor, Request $request, bool $primary = false): ItemImage
    {
        if ($primary) {
            $item->images()->update(['is_primary' => false]);
        }

        $itemImage = ItemImage::create([
            'item_id' => $item->id,
            'image_path' => $image->store('items', 'public'),
            'is_primary' => $primary,
        ]);

        $this->auditService->record('inventory', 'item_image_uploaded', $actor, $itemImage, newValues: $itemImage->toArray(), request: $request);

        return $itemImage;
    }

    public function deleteImage(ItemImage $image, User $actor, Request $request): void
    {
        $oldValues = $image->toArray();
        $image->delete();
        $this->auditService->record('inventory', 'item_image_deleted', $actor, null, $oldValues, request: $request);
    }

    public function normalizedAvailability(int $quantity, int $threshold, string $requested): string
    {
        if (in_array($requested, [Item::AVAILABILITY_ARCHIVED, Item::AVAILABILITY_UNAVAILABLE, Item::AVAILABILITY_BORROWED], true)) {
            return $requested;
        }

        return $quantity <= $threshold ? Item::AVAILABILITY_LOW_STOCK : Item::AVAILABILITY_AVAILABLE;
    }

    /**
     * @return array<string, int>
     */
    public function impactSummary(Item $item): array
    {
        return [
            'images' => $item->images()->count(),
            'stock_movements' => $item->stockMovements()->count(),
            'borrowing_lines' => $item->borrowRequestItems()->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function itemPayload(array $data): array
    {
        return collect($data)->only([
            'category_id',
            'location_id',
            'asset_code',
            'name',
            'description',
            'brand',
            'model',
            'serial_number',
            'unit',
            'low_stock_threshold',
            'condition_status',
            'availability_status',
            'purchase_date',
            'purchase_cost',
        ])->all();
    }

    private function movementAfter(int $before, string $type, int $quantityChanged): int
    {
        return match ($type) {
            StockMovement::TYPE_IN, StockMovement::TYPE_RETURN => $before + abs($quantityChanged),
            StockMovement::TYPE_OUT, StockMovement::TYPE_RELEASE, StockMovement::TYPE_DAMAGE, StockMovement::TYPE_LOST => $before - abs($quantityChanged),
            default => $before + $quantityChanged,
        };
    }

    private function auditActionForMovement(string $type): string
    {
        return match ($type) {
            StockMovement::TYPE_IN => 'stock_added',
            StockMovement::TYPE_OUT => 'stock_removed',
            StockMovement::TYPE_RELEASE => 'stock_released',
            StockMovement::TYPE_RETURN => 'stock_returned',
            StockMovement::TYPE_DAMAGE => 'damaged_marked',
            StockMovement::TYPE_LOST => 'lost_marked',
            StockMovement::TYPE_CORRECTION => 'stock_corrected',
            default => 'stock_adjusted',
        };
    }

    private function maybeNotifyLowStock(Item $item, User $actor, Request $request, bool $wasLowStock): void
    {
        if ($wasLowStock || $item->availability_status !== Item::AVAILABILITY_LOW_STOCK) {
            return;
        }

        $this->notificationService->notifyRoleCodes(
            [Role::ADMIN, Role::INVENTORY_STAFF],
            'warning',
            'Low stock detected',
            "{$item->name} ({$item->asset_code}) is at or below its low-stock threshold.",
            ['item_id' => $item->id, 'quantity' => $item->quantity_available, 'threshold' => $item->low_stock_threshold]
        );

        $this->auditService->record('inventory', 'low_stock_detected', $actor, $item, metadata: [
            'quantity' => $item->quantity_available,
            'threshold' => $item->low_stock_threshold,
        ], severity: AuditLog::SEVERITY_WARNING, request: $request);
    }
}
