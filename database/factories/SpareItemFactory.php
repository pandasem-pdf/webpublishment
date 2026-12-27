<?php

namespace Database\Factories;

use App\Models\SpareItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpareItem>
 */
class SpareItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SP-'.fake()->unique()->numerify('####'),
            'description' => fake()->words(3, true),
            'unit' => 'pcs',
            'quantity_on_hand' => 10,
            'reorder_level' => 2,
            'is_active' => true,
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn (): array => ['quantity_on_hand' => 1, 'reorder_level' => 5]);
    }
}
