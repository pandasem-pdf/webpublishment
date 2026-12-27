<?php

namespace App\Http\Requests;

use App\Enums\TriggerType;
use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMaintenancePlanRequest extends FormRequest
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
            'asset_id' => ['required', 'exists:assets,id'],
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/', Rule::unique('maintenance_plans', 'code')->ignore($this->route('maintenance_plan'))],
            'task' => ['required', 'string', 'max:255'],
            'trigger_type' => ['required', Rule::enum(TriggerType::class)],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:3650', 'required_if:trigger_type,calendar,dual'],
            'interval_hours' => ['nullable', 'numeric', 'min:0.01', 'max:1000000', 'required_if:trigger_type,hours,dual'],
            // Baselines are intentionally excluded. They advance only through
            // Chief Engineer closure in WorkOrderWorkflow.
            'source_label' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $trigger = TriggerType::from((string) $this->input('trigger_type'));
                $isActive = $this->boolean('is_active', true);
                $asset = Asset::find($this->integer('asset_id'));
                $plan = $this->route('maintenance_plan');

                $hasCalendarBaseline = $plan?->last_completion_date !== null;
                $hasHoursBaseline = $plan?->last_completion_hours !== null;

                if ($trigger->requiresCalendar() && ! $hasCalendarBaseline && $isActive) {
                    $validator->errors()->add('last_completion_date', 'This plan has no calendar baseline. Create a new plan with the verified baseline; baselines cannot be edited directly.');
                }

                if ($trigger->requiresHours()) {
                    if ($isActive && ! $hasHoursBaseline) {
                        $validator->errors()->add('last_completion_hours', 'This plan has no running-hours baseline. Create a new plan with the verified baseline; baselines cannot be edited directly.');
                    }

                    if ($asset !== null && ! $asset->uses_running_hours) {
                        $validator->errors()->add('asset_id', 'The selected asset is not configured to use a running-hour meter.');
                    }
                }
            },
        ];
    }
}
