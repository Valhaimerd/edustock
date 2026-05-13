<?php

namespace App\Http\Requests\Borrowing;

use App\Models\ReturnRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReturnRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('processReturn', $this->route('borrowRequestItem')) ?? false;
    }

    public function rules(): array
    {
        return [
            'quantity_returned' => ['required', 'integer', 'min:1'],
            'return_condition' => ['required', Rule::in([
                ReturnRecord::CONDITION_GOOD,
                ReturnRecord::CONDITION_DAMAGED,
                ReturnRecord::CONDITION_LOST,
                ReturnRecord::CONDITION_INCOMPLETE,
            ])],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $line = $this->route('borrowRequestItem');
                $remaining = $line?->remainingReturnQuantity() ?? 0;
                if ((int) $this->input('quantity_returned') > $remaining) {
                    $validator->errors()->add('quantity_returned', "Returned quantity cannot exceed the remaining quantity ({$remaining}).");
                }
            },
        ];
    }
}
