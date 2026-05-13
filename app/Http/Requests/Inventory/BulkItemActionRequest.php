<?php

namespace App\Http\Requests\Inventory;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkItemActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory.update') || $this->user()?->hasPermission('inventory.delete') || $this->user()?->hasPermission('inventory.export');
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['soft_delete', 'status_update', 'export'])],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:items,id'],
            'availability_status' => ['required_if:action,status_update', Rule::in(Item::AVAILABILITIES)],
        ];
    }
}
