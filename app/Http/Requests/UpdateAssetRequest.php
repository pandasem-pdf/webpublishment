<?php

namespace App\Http\Requests;

use App\Enums\AssetStatus;
use App\Enums\Criticality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/', Rule::unique('assets', 'code')->ignore($this->route('asset'))],
            'name' => ['required', 'string', 'max:255'],
            'subsystem' => ['required', 'string', 'max:96'],
            'location' => ['required', 'string', 'max:128'],
            'criticality' => ['required', Rule::enum(Criticality::class)],
            'service_status' => ['required', Rule::enum(AssetStatus::class)],
            'uses_running_hours' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
