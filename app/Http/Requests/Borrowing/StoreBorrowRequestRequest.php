<?php

namespace App\Http\Requests\Borrowing;

use App\Models\BorrowRequest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBorrowRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BorrowRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'purpose' => ['required', 'string', 'max:2000'],
            'requested_at' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after:requested_at'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                if (! $user || $user->status !== User::STATUS_ACTIVE) {
                    $validator->errors()->add('borrower', 'Only active borrowers can submit requests.');
                    return;
                }

                $seen = [];
                foreach ($this->input('items', []) as $index => $line) {
                    $itemId = (int) ($line['item_id'] ?? 0);
                    $quantity = (int) ($line['quantity'] ?? 0);
                    if (! $itemId) {
                        continue;
                    }

                    if (in_array($itemId, $seen, true)) {
                        $validator->errors()->add("items.{$index}.item_id", 'Duplicate items in the same request are not allowed.');
                        continue;
                    }
                    $seen[] = $itemId;

                    $item = Item::find($itemId);
                    if (! $item || $item->trashed() || $item->availability_status !== Item::AVAILABILITY_AVAILABLE || $item->quantity_available < 1) {
                        $validator->errors()->add("items.{$index}.item_id", 'The selected item is not borrowable.');
                        continue;
                    }

                    if ($quantity > $item->quantity_available) {
                        $validator->errors()->add("items.{$index}.quantity", 'Requested quantity exceeds available quantity.');
                    }

                    $hasDuplicate = BorrowRequest::where('borrower_id', $user->id)
                        ->whereIn('status', BorrowRequest::ACTIVE_STATUSES)
                        ->whereHas('items', fn ($query) => $query->where('item_id', $itemId))
                        ->exists();

                    if ($hasDuplicate) {
                        $validator->errors()->add("items.{$index}.item_id", 'You already have an active request for this item.');
                    }
                }
            },
        ];
    }
}
