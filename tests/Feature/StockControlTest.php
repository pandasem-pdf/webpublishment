<?php

namespace Tests\Feature;

use App\Enums\WorkOrderState;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_issue_reduces_stock_and_creates_one_signed_movement(): void
    {
        [$technician, $order] = $this->inProgressOrder();
        $spare = SpareItem::factory()->create(['quantity_on_hand' => 3, 'reorder_level' => 1]);

        $this->actingAs($technician)->post(route('spares.issues.store', $spare), [
            'work_order_id' => $order->id,
            'quantity' => 2,
            'reason' => 'Synthetic issue for maintenance task.',
        ])->assertRedirect();

        $this->assertEquals(1, (float) $spare->fresh()->quantity_on_hand);
        $movement = SpareMovement::query()->firstOrFail();
        $this->assertEquals(-2, (float) $movement->quantity);
        $this->assertEquals(1, (float) $movement->balance_after);
        $this->assertDatabaseHas('audit_events', ['action' => 'spare.issued']);
    }

    public function test_insufficient_stock_is_rejected_without_negative_balance(): void
    {
        [$technician, $order] = $this->inProgressOrder();
        $spare = SpareItem::factory()->create(['quantity_on_hand' => 2]);

        $this->actingAs($technician)->post(route('spares.issues.store', $spare), [
            'work_order_id' => $order->id,
            'quantity' => 3,
        ])->assertSessionHasErrors('quantity');

        $this->assertEquals(2, (float) $spare->fresh()->quantity_on_hand);
        $this->assertSame(0, SpareMovement::query()->count());
    }

    public function test_spare_can_only_be_issued_to_in_progress_work_order(): void
    {
        [$technician, $order] = $this->inProgressOrder();
        $order->update(['state' => WorkOrderState::Open]);
        $spare = SpareItem::factory()->create(['quantity_on_hand' => 5]);

        $this->actingAs($technician)->post(route('spares.issues.store', $spare), [
            'work_order_id' => $order->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('work_order_id');

        $this->assertEquals(5, (float) $spare->fresh()->quantity_on_hand);
    }

    public function test_viewer_cannot_issue_stock(): void
    {
        [$technician, $order] = $this->inProgressOrder();
        $viewer = User::factory()->viewer()->create();
        $spare = SpareItem::factory()->create(['quantity_on_hand' => 5]);

        $this->actingAs($viewer)->post(route('spares.issues.store', $spare), [
            'work_order_id' => $order->id,
            'quantity' => 1,
        ])->assertForbidden();

        $this->assertEquals(5, (float) $spare->fresh()->quantity_on_hand);
    }

    public function test_chief_engineer_adjustment_creates_traceable_movement(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $spare = SpareItem::factory()->create(['quantity_on_hand' => 3]);

        $this->actingAs($chief)->post(route('spares.adjustments.store', $spare), [
            'quantity_on_hand' => 10,
            'reason' => 'Quarterly synthetic stock count correction.',
        ])->assertRedirect();

        $this->assertEquals(10, (float) $spare->fresh()->quantity_on_hand);
        $movement = SpareMovement::query()->firstOrFail();
        $this->assertEquals(7, (float) $movement->quantity);
        $this->assertEquals(10, (float) $movement->balance_after);
    }

    public function test_adjustment_requires_reason_and_chief_role(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $spare = SpareItem::factory()->create(['quantity_on_hand' => 3]);

        $this->actingAs($chief)->post(route('spares.adjustments.store', $spare), [
            'quantity_on_hand' => 4,
            'reason' => '',
        ])->assertSessionHasErrors('reason');

        $this->actingAs($technician)->post(route('spares.adjustments.store', $spare), [
            'quantity_on_hand' => 4,
            'reason' => 'Unauthorised adjustment attempt.',
        ])->assertForbidden();

        $this->assertEquals(3, (float) $spare->fresh()->quantity_on_hand);
    }

    public function test_new_spare_records_an_opening_stock_movement(): void
    {
        $chief = User::factory()->chiefEngineer()->create();

        $this->actingAs($chief)->post(route('spares.store'), [
            'code' => 'SP-OPEN',
            'description' => 'Synthetic opening-stock item',
            'unit' => 'pcs',
            'quantity_on_hand' => 7,
            'reorder_level' => 2,
            'is_active' => 1,
        ])->assertRedirect();

        $spare = SpareItem::query()->where('code', 'SP-OPEN')->firstOrFail();
        $this->assertEquals(7, (float) $spare->quantity_on_hand);

        $movement = SpareMovement::query()->where('spare_item_id', $spare->id)->firstOrFail();
        $this->assertEquals(7, (float) $movement->quantity);
        $this->assertEquals(7, (float) $movement->balance_after);
        $this->assertDatabaseHas('audit_events', ['action' => 'spare_item.created']);
    }

    public function test_spare_update_cannot_overwrite_stock_quantity(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $spare = SpareItem::factory()->create(['quantity_on_hand' => 4]);

        $this->actingAs($chief)->put(route('spares.update', $spare), [
            'code' => $spare->code,
            'description' => $spare->description,
            'unit' => $spare->unit,
            'reorder_level' => 5,
            'quantity_on_hand' => 99,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertEquals(4, (float) $spare->fresh()->quantity_on_hand);
    }

    /**
     * @return array{0: User, 1: WorkOrder}
     */
    private function inProgressOrder(): array
    {
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->for(Asset::factory())->calendar()->create();
        $order = WorkOrder::factory()->create([
            'plan_id' => $plan->id,
            'state' => WorkOrderState::InProgress,
            'assigned_to' => $technician->id,
            'started_at' => now()->subHour(),
        ]);

        return [$technician, $order];
    }
}
