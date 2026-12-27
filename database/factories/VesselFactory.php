<?php

namespace Database\Factories;

use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vessel>
 */
class VesselFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'TV-'.fake()->unique()->numerify('###'),
            'name' => 'Training Vessel '.fake()->unique()->word(),
            'description' => 'Synthetic training vessel used for MNA4003.',
            'timezone' => 'Asia/Kuala_Lumpur',
        ];
    }
}
