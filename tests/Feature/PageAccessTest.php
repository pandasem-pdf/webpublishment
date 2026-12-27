<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_roles_can_open_read_only_pages(): void
    {
        $asset = Asset::factory()->metered()->create();
        $plan = MaintenancePlan::factory()->for($asset)->dual()->create();

        foreach ([
            User::factory()->chiefEngineer()->create(),
            User::factory()->technician()->create(),
            User::factory()->viewer()->create(),
        ] as $user) {
            $this->actingAs($user)->get(route('assets.index'))->assertOk();
            $this->actingAs($user)->get(route('assets.show', $asset))->assertOk();
            $this->actingAs($user)->get(route('plans.index'))->assertOk();
            $this->actingAs($user)->get(route('plans.show', $plan))->assertOk();
            $this->actingAs($user)->get(route('work-orders.index'))->assertOk();
            $this->actingAs($user)->get(route('spares.index'))->assertOk();
            $this->actingAs($user)->get(route('reports.index'))->assertOk();
        }
    }

    public function test_technician_only_sees_assigned_work_orders_in_register(): void
    {
        $technician = User::factory()->technician()->create();
        $otherTechnician = User::factory()->technician()->create();
        $planA = MaintenancePlan::factory()->for(Asset::factory())->calendar()->create();
        $planB = MaintenancePlan::factory()->for(Asset::factory())->calendar()->create();
        WorkOrder::factory()->create(['plan_id' => $planA->id, 'assigned_to' => $technician->id]);
        WorkOrder::factory()->create(['plan_id' => $planB->id, 'assigned_to' => $otherTechnician->id]);

        $this->actingAs($technician)->get(route('work-orders.index'))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders): bool => $orders->total() === 1);
    }
}
