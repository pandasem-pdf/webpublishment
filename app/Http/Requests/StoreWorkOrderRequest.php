<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkOrderRequest extends FormRequest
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
            'plan_id' => ['required', 'exists:maintenance_plans,id'],
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', Role::Technician->value)->where('is_active', true),
            ],
        ];
    }
}
