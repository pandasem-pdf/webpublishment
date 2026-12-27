<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSpareAdjustmentRequest extends FormRequest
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
            'quantity_on_hand' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
