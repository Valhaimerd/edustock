<?php

namespace App\Http\Requests\Borrowing;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;

class CancelBorrowRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cancel', $this->route('borrowRequest')) ?? false;
    }

    public function rules(): array
    {
        $requiresRemarks = $this->user()?->hasRole(Role::ADMIN) || $this->user()?->hasRole(Role::INVENTORY_STAFF);

        return [
            'row_version' => ['required', 'integer', 'min:1'],
            'remarks' => [$requiresRemarks ? 'required' : 'nullable', 'string', 'max:2000'],
        ];
    }
}
