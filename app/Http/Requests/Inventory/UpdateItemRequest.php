<?php

namespace App\Http\Requests\Inventory;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('item')) ?? false;
    }

    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'asset_code' => ['required', 'string', 'max:80', Rule::unique('items', 'asset_code')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'brand' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:40'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'condition_status' => ['required', Rule::in(Item::CONDITIONS)],
            'availability_status' => ['required', Rule::in(Item::AVAILABILITIES)],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'row_version' => ['required', 'integer', 'min:1'],
        ];
    }
}
