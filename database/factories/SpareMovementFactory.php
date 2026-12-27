<?php

namespace Database\Factories;

use App\Enums\SpareMovementType;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpareMovement>
 */
class SpareMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'spare_item_id' => SpareItem::factory(),
            'work_order_id' => null,
            'type' => SpareMovementType::Issue,
            'quantity' => -1,
            'balance_after' => 9,
            'actor_id' => User::factory(),
            'reason' => 'Synthetic issue',
            'occurred_at' => now(),
        ];
    }
}
