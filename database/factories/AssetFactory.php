<?php

namespace Database\Factories;

use App\Enums\AssetStatus;
use App\Enums\Criticality;
use App\Models\Asset;
use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vessel_id' => Vessel::factory(),
            'code' => 'A'.fake()->unique()->numerify('##'),
            'name' => fake()->words(3, true),
            'subsystem' => fake()->randomElement(['Propulsion', 'Electrical power', 'Bilge system', 'Fire main', 'Steering', 'Cooling', 'Compressed air']),
            'location' => 'Engine room',
            'criticality' => Criticality::Medium,
            'service_status' => AssetStatus::InService,
            'uses_running_hours' => false,
            'notes' => null,
        ];
    }

    public function metered(): static
    {
        return $this->state(fn (): array => ['uses_running_hours' => true]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn (): array => ['service_status' => AssetStatus::Withdrawn]);
    }
}
