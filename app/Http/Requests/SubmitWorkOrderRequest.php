<?php

namespace App\Http\Requests;

use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitWorkOrderRequest extends FormRequest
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
            'actual_completion_date' => ['required', 'date', 'before_or_equal:today'],
            'actual_completion_hours' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'completion_evidence' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var WorkOrder|null $order */
                $order = $this->route('work_order');
                $plan = $order?->plan;

                if ($plan === null) {
                    return;
                }

                if ($plan->last_completion_date !== null && $this->filled('actual_completion_date')) {
                    $completionDate = CarbonImmutable::parse((string) $this->input('actual_completion_date'))->startOfDay();
                    if ($completionDate->lessThan($plan->last_completion_date->startOfDay())) {
                        $validator->errors()->add('actual_completion_date', 'The actual completion date cannot be earlier than the plan baseline date of '.$plan->last_completion_date->toDateString().'.');
                    }
                }

                if (! $plan->trigger_type->requiresHours()) {
                    return;
                }

                if (! $this->filled('actual_completion_hours')) {
                    $validator->errors()->add('actual_completion_hours', 'Actual completion hours are required for this plan.');

                    return;
                }

                $hours = (float) $this->input('actual_completion_hours');
                $baseline = $plan->last_completion_hours !== null ? (float) $plan->last_completion_hours : null;
                if ($baseline !== null && $hours < $baseline) {
                    $validator->errors()->add('actual_completion_hours', 'Actual completion hours cannot be lower than the plan baseline of '.number_format($baseline, 2).' hours.');
                }
            },
        ];
    }
}
