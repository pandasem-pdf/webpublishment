<?php

namespace Database\Factories;

use App\Enums\TriggerType;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenancePlan>
 */
class MaintenancePlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'code' => 'PLAN-'.fake()->unique()->numerify('####'),
            'task' => 'Synthetic maintenance task',
            'trigger_type' => TriggerType::Calendar,
            'interval_days' => 30,
            'interval_hours' => null,
            'last_completion_date' => now()->subDays(10)->toDateString(),
            'last_completion_hours' => null,
            'source_label' => 'Synthetic teaching scenario',
            'notes' => null,
            'is_active' => true,
            'created_by' => null,
        ];
    }

    public function calendar(int $days = 30): static
    {
        return $this->state(fn (): array => [
            'trigger_type' => TriggerType::Calendar,
            'interval_days' => $days,
            'interval_hours' => null,
            'last_completion_hours' => null,
        ]);
    }

    public function hours(float $interval = 250, float $baseline = 1000): static
    {
        return $this->state(fn (): array => [
            'trigger_type' => TriggerType::Hours,
            'interval_days' => null,
            'interval_hours' => $interval,
            'last_completion_date' => null,
            'last_completion_hours' => $baseline,
        ]);
    }

    public function dual(int $days = 60, float $intervalHours = 300, float $baselineHours = 1000): static
    {
        return $this->state(fn (): array => [
            'trigger_type' => TriggerType::Dual,
            'interval_days' => $days,
            'interval_hours' => $intervalHours,
            'last_completion_date' => now()->subDays($days)->toDateString(),
            'last_completion_hours' => $baselineHours,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
