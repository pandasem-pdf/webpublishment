<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\MeterReading;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeterReading>
 */
class MeterReadingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory()->metered(),
            'hours' => fake()->randomFloat(2, 100, 5000),
            'recorded_at' => now()->subDay(),
            'recorded_by' => User::factory(),
            'notes' => null,
        ];
    }
}
