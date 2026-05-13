<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('location')) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'building' => ['nullable', 'string', 'max:120'],
            'room' => ['nullable', 'string', 'max:80'],
            'custodian_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:active,inactive'],
        ];
    }
}
