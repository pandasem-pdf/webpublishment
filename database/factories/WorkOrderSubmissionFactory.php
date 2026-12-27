<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderSubmission>
 */
class WorkOrderSubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'submitted_by' => User::factory()->technician(),
            'actual_completion_date' => now()->toDateString(),
            'actual_completion_hours' => 1500,
            'completion_evidence' => 'Synthetic completion evidence.',
            'submitted_at' => now()->subHour(),
        ];
    }
}
