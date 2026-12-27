<?php

namespace Tests\Feature;

use App\Enums\WorkOrderState;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderSubmission;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_chief_engineer_can_open_a_work_order_and_duplicate_is_rejected(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();

        $this->actingAs($chief)->post(route('work-orders.store'), [
            'plan_id' => $plan->id,
            'assigned_to' => $technician->id,
        ])->assertRedirect();

        $order = WorkOrder::query()->firstOrFail();
        $this->assertSame('open', $order->state->value);
        $this->assertSame($technician->id, $order->assigned_to);

        $this->actingAs($chief)->post(route('work-orders.store'), [
            'plan_id' => $plan->id,
            'assigned_to' => $technician->id,
        ])->assertSessionHasErrors('plan_id');

        $this->assertSame(1, WorkOrder::query()->count());
    }

    public function test_database_rejects_a_second_active_order_for_the_same_plan(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();

        WorkOrder::factory()->create([
            'plan_id' => $plan->id,
            'created_by' => $chief->id,
            'assigned_to' => $technician->id,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        WorkOrder::factory()->create([
            'plan_id' => $plan->id,
            'created_by' => $chief->id,
        ]);
    }

    public function test_complete_workflow_submit_return_resubmit_and_close_updates_baseline_once(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();
        $order = $this->openOrder($plan, $chief, $technician);

        $this->actingAs($technician)->post(route('work-orders.start', $order))
            ->assertRedirect();
        $this->assertSame('in_progress', $order->fresh()->state->value);
        $this->assertSame($technician->id, $order->fresh()->started_by);

        $this->actingAs($technician)->post(route('work-orders.submit', $order), [
            'actual_completion_date' => now()->toDateString(),
            'completion_evidence' => 'Synthetic inspection completed and pressure readings recorded.',
        ])->assertRedirect();
        $this->assertSame('submitted', $order->fresh()->state->value);
        $this->assertSame(1, WorkOrderSubmission::query()->count());
        $this->assertSame($plan->last_completion_date->toDateString(), $plan->fresh()->last_completion_date->toDateString());

        $this->actingAs($chief)->post(route('work-orders.return', $order), [
            'return_reason' => 'Evidence photograph reference is missing.',
        ])->assertRedirect();
        $this->assertSame('in_progress', $order->fresh()->state->value);
        $this->assertNotNull(WorkOrderSubmission::query()->firstOrFail()->returned_at);
        $this->assertSame(1, WorkOrderSubmission::query()->count());

        $this->actingAs($technician)->post(route('work-orders.submit', $order), [
            'actual_completion_date' => now()->toDateString(),
            'completion_evidence' => 'Resubmitted with synthetic evidence reference EV-002.',
        ])->assertRedirect();
        $this->assertSame(2, WorkOrderSubmission::query()->count());

        $this->actingAs($chief)->post(route('work-orders.close', $order), [
            'closure_notes' => 'Evidence reviewed and accepted.',
        ])->assertRedirect();

        $closed = $order->fresh();
        $this->assertSame('closed', $closed->state->value);
        $this->assertSame(now()->toDateString(), $plan->fresh()->last_completion_date->toDateString());
        $this->assertNotNull($closed->approved_at);
        $this->assertNotNull(WorkOrderSubmission::query()->whereNotNull('approved_at')->first());

        $baseline = $plan->fresh()->last_completion_date->toDateString();

        $this->actingAs($chief)->post(route('work-orders.close', $order))
            ->assertSessionHasErrors('state');

        $this->assertSame($baseline, $plan->fresh()->last_completion_date->toDateString());
    }

    public function test_hours_plan_closure_advances_hours_baseline_from_actual_completion(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->metered()->create();
        MeterReading::factory()->for($asset)->create(['hours' => 1500, 'recorded_at' => now()->subHour()]);
        $plan = MaintenancePlan::factory()->for($asset)->hours(250, 1200)->create();
        $order = $this->openOrder($plan, $chief, $technician);
        $order->update([
            'state' => WorkOrderState::Submitted,
            'submitted_at' => now()->subHour(),
            'submitted_by' => $technician->id,
            'actual_completion_date' => now()->toDateString(),
            'actual_completion_hours' => 1450,
            'completion_evidence' => 'Synthetic oil-filter replacement completed at 1450 hours.',
        ]);

        $this->actingAs($chief)->post(route('work-orders.close', $order))
            ->assertRedirect();

        $this->assertEquals(1450, (float) $plan->fresh()->last_completion_hours);
    }

    public function test_technician_cannot_close_a_submitted_order(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();
        $order = $this->openOrder($plan, $chief, $technician);
        $order->update([
            'state' => WorkOrderState::Submitted,
            'submitted_at' => now()->subHour(),
            'submitted_by' => $technician->id,
            'actual_completion_date' => now()->toDateString(),
            'completion_evidence' => 'Synthetic completion evidence for permission test.',
        ]);
        $baseline = $plan->last_completion_date->toDateString();

        $this->actingAs($technician)->post(route('work-orders.close', $order))->assertForbidden();

        $this->assertSame('submitted', $order->fresh()->state->value);
        $this->assertSame($baseline, $plan->fresh()->last_completion_date->toDateString());
    }

    public function test_viewer_cannot_call_state_change_endpoint_directly(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();
        $viewer = User::factory()->viewer()->create();
        $order = $this->openOrder($plan, $chief, $technician);
        $order->update([
            'state' => WorkOrderState::Submitted,
            'submitted_at' => now()->subHour(),
            'actual_completion_date' => now()->toDateString(),
            'completion_evidence' => 'Synthetic evidence for viewer permission test.',
        ]);

        $this->actingAs($viewer)->post(route('work-orders.close', $order))->assertForbidden();

        $this->assertSame('submitted', $order->fresh()->state->value);
    }

    public function test_open_order_cannot_jump_directly_to_closed(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();
        $order = $this->openOrder($plan, $chief, $technician);

        $this->actingAs($chief)->post(route('work-orders.close', $order))
            ->assertSessionHasErrors('state');

        $this->assertSame('open', $order->fresh()->state->value);
    }

    public function test_submission_requires_completion_evidence(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();
        $order = $this->openOrder($plan, $chief, $technician);
        $order->update(['state' => WorkOrderState::InProgress, 'started_at' => now()]);

        $this->actingAs($technician)->post(route('work-orders.submit', $order), [
            'actual_completion_date' => now()->toDateString(),
            'completion_evidence' => '',
        ])->assertSessionHasErrors('completion_evidence');

        $this->assertSame('in_progress', $order->fresh()->state->value);
        $this->assertSame(0, WorkOrderSubmission::query()->count());
    }

    public function test_unassigned_technician_cannot_start_another_technicians_order(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();
        $otherTechnician = User::factory()->technician()->create();
        $order = $this->openOrder($plan, $chief, $technician);

        $this->actingAs($otherTechnician)->post(route('work-orders.start', $order))->assertForbidden();

        $this->assertSame('open', $order->fresh()->state->value);
    }

    public function test_completion_date_cannot_predate_the_plan_baseline(): void
    {
        [$chief, $technician, $plan] = $this->calendarSetup();
        $order = $this->openOrder($plan, $chief, $technician);
        $order->update(['state' => WorkOrderState::InProgress, 'started_at' => now()]);

        $this->actingAs($technician)->post(route('work-orders.submit', $order), [
            'actual_completion_date' => $plan->last_completion_date->subDay()->toDateString(),
            'completion_evidence' => 'Synthetic completion evidence with an invalid earlier date.',
        ])->assertSessionHasErrors('actual_completion_date');

        $this->assertSame('in_progress', $order->fresh()->state->value);
        $this->assertSame(0, WorkOrderSubmission::query()->count());
    }

    public function test_completion_date_cannot_predate_the_work_order_creation(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->create(['uses_running_hours' => false]);
        $plan = MaintenancePlan::factory()->for($asset)->calendar(30)->create([
            'last_completion_date' => now()->subDays(60)->toDateString(),
        ]);
        $order = $this->openOrder($plan, $chief, $technician);
        $order->forceFill(['created_at' => now()->subDays(2)])->save();
        $order->update(['state' => WorkOrderState::InProgress, 'started_at' => now()]);

        $this->actingAs($technician)->post(route('work-orders.submit', $order), [
            'actual_completion_date' => now()->subDays(5)->toDateString(),
            'completion_evidence' => 'Synthetic completion evidence dated before the order was opened.',
        ])->assertSessionHasErrors('actual_completion_date');

        $this->assertSame('in_progress', $order->fresh()->state->value);
    }

    public function test_technician_only_sees_their_own_orders_in_related_screens(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $otherTechnician = User::factory()->technician()->create();
        $asset = Asset::factory()->create(['uses_running_hours' => false]);
        $ownPlan = MaintenancePlan::factory()->for($asset)->calendar(30)->create([
            'code' => 'CAL-OWN',
            'last_completion_date' => now()->subDays(10)->toDateString(),
        ]);
        $otherPlan = MaintenancePlan::factory()->for($asset)->calendar(30)->create([
            'code' => 'CAL-OTHER',
            'last_completion_date' => now()->subDays(10)->toDateString(),
        ]);
        $ownOrder = $this->openOrder($ownPlan, $chief, $technician);
        $ownOrder->update(['reference' => 'WO-OWN-VISIBLE']);
        $otherOrder = $this->openOrder($otherPlan, $chief, $otherTechnician);
        $otherOrder->update(['reference' => 'WO-OTHER-HIDDEN']);

        $csv = $this->actingAs($technician)->get(route('reports.work-orders'))->assertOk()->streamedContent();
        $this->assertStringContainsString('WO-OWN-VISIBLE', $csv);
        $this->assertStringNotContainsString('WO-OTHER-HIDDEN', $csv);

        $this->actingAs($technician)->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('WO-OWN-VISIBLE')
            ->assertDontSee('WO-OTHER-HIDDEN');

        $this->actingAs($technician)->get(route('plans.show', $otherPlan))
            ->assertOk()
            ->assertDontSee('WO-OTHER-HIDDEN');

        $this->actingAs($technician)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('WO-OWN-VISIBLE')
            ->assertDontSee('WO-OTHER-HIDDEN');
    }

    /**
     * @return array{0: User, 1: User, 2: MaintenancePlan}
     */
    private function calendarSetup(): array
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->create(['uses_running_hours' => false]);
        $plan = MaintenancePlan::factory()->for($asset)->calendar(30)->create([
            'last_completion_date' => now()->subDays(10)->toDateString(),
        ]);

        return [$chief, $technician, $plan];
    }

    private function openOrder(MaintenancePlan $plan, User $chief, User $technician): WorkOrder
    {
        return WorkOrder::factory()->create([
            'plan_id' => $plan->id,
            'created_by' => $chief->id,
            'assigned_to' => $technician->id,
        ]);
    }
}
