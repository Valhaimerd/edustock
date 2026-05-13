<?php

namespace App\Http\Requests\Inventory;

use App\Models\StockMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', StockMovement::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'movement_type' => ['required', Rule::in(StockMovement::TYPES)],
            'quantity_changed' => ['required', 'integer', 'not_in:0'],
            'remarks' => ['required', 'string', 'max:1000'],
        ];
    }
}
