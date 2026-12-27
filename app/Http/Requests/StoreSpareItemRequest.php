<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSpareItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/', 'unique:spare_items,code'],
            'description' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:24'],
            'quantity_on_hand' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
