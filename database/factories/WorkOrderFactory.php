<?php

namespace Database\Factories;

use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => MaintenancePlan::factory(),
            'reference' => 'WO-'.Str::upper(Str::random(10)),
            'state' => WorkOrderState::Open,
            'assigned_to' => null,
            'created_by' => User::factory()->chiefEngineer(),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn (): array => [
            'state' => WorkOrderState::InProgress,
            'started_at' => now()->subHour(),
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'state' => WorkOrderState::Submitted,
            'submitted_at' => now()->subHour(),
            'actual_completion_date' => now()->toDateString(),
            'completion_evidence' => 'Synthetic completion evidence for testing.',
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'state' => WorkOrderState::Closed,
            'approved_at' => now()->subHour(),
            'actual_completion_date' => now()->toDateString(),
            'completion_evidence' => 'Synthetic completion evidence for testing.',
        ]);
    }
}
