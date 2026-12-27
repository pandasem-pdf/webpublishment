<?php

namespace App\Http\Requests;

use App\Enums\AssetStatus;
use App\Enums\Criticality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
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
            'vessel_id' => ['required', 'exists:vessels,id'],
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/', 'unique:assets,code'],
            'name' => ['required', 'string', 'max:255'],
            'subsystem' => ['required', 'string', 'max:96'],
            'location' => ['required', 'string', 'max:128'],
            'criticality' => ['required', Rule::enum(Criticality::class)],
            'service_status' => ['required', Rule::enum(AssetStatus::class)],
            'uses_running_hours' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Use uppercase letters, numbers and hyphens only (for example A11).',
        ];
    }
}
