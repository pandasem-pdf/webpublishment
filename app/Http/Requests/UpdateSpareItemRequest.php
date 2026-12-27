<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpareItemRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/', Rule::unique('spare_items', 'code')->ignore($this->route('spare_item'))],
            'description' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:24'],
            // quantity_on_hand is intentionally excluded. Stock changes must use
            // a signed, auditable movement through StockService.
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
