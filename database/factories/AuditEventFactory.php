<?php

namespace Database\Factories;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditEvent>
 */
class AuditEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'action' => 'synthetic.event',
            'auditable_type' => null,
            'auditable_id' => null,
            'changes' => ['example' => true],
            'reason' => null,
            'ip_address' => '127.0.0.1',
        ];
    }
}
