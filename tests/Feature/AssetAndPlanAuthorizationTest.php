<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\Vessel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetAndPlanAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_cannot_create_asset_even_with_valid_payload(): void
    {
        $viewer = User::factory()->viewer()->create();
        $vessel = Vessel::factory()->create();

        $this->actingAs($viewer)->post(route('assets.store'), [
            'vessel_id' => $vessel->id,
            'code' => 'A99',
            'name' => 'Synthetic pump',
            'subsystem' => 'Cooling',
            'location' => 'Engine room',
            'criticality' => 'medium',
            'service_status' => 'in_service',
        ])->assertForbidden();

        $this->assertDatabaseMissing('assets', ['code' => 'A99']);
    }

    public function test_technician_cannot_create_maintenance_plan(): void
    {
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->create();

        $this->actingAs($technician)->post(route('plans.store'), [
            'asset_id' => $asset->id,
            'code' => 'CAL-X',
            'task' => 'Unauthorised plan',
            'trigger_type' => 'calendar',
            'interval_days' => 30,
            'last_completion_date' => now()->subDay()->toDateString(),
            'is_active' => 1,
        ])->assertForbidden();

        $this->assertDatabaseMissing('maintenance_plans', ['code' => 'CAL-X']);
    }

    public function test_chief_engineer_can_create_asset(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();

        $this->actingAs($chief)->post(route('assets.store'), [
            'vessel_id' => $vessel->id,
            'code' => 'A99',
            'name' => 'Synthetic pump',
            'subsystem' => 'Cooling',
            'location' => 'Engine room',
            'criticality' => 'high',
            'service_status' => 'in_service',
            'uses_running_hours' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('assets', ['code' => 'A99', 'uses_running_hours' => true]);
        $this->assertDatabaseHas('audit_events', ['action' => 'asset.created']);
    }

    public function test_active_calendar_plan_requires_baseline_date(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->create();

        $this->actingAs($chief)->post(route('plans.store'), [
            'asset_id' => $asset->id,
            'code' => 'CAL-NOBASE',
            'task' => 'Missing baseline',
            'trigger_type' => 'calendar',
            'interval_days' => 30,
            'is_active' => 1,
        ])->assertSessionHasErrors('last_completion_date');

        $this->assertDatabaseMissing('maintenance_plans', ['code' => 'CAL-NOBASE']);
    }

    public function test_hours_plan_requires_metered_asset_and_baseline(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->create(['uses_running_hours' => false]);

        $this->actingAs($chief)->post(route('plans.store'), [
            'asset_id' => $asset->id,
            'code' => 'HRS-BAD',
            'task' => 'Hours plan on unmetered asset',
            'trigger_type' => 'hours',
            'interval_hours' => 250,
            'last_completion_hours' => 1000,
            'is_active' => 1,
        ])->assertSessionHasErrors('asset_id');
    }

    public function test_chief_engineer_can_create_valid_calendar_plan(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->create();

        $this->actingAs($chief)->post(route('plans.store'), [
            'asset_id' => $asset->id,
            'code' => 'CAL-OK',
            'task' => 'Inspect synthetic valve',
            'trigger_type' => 'calendar',
            'interval_days' => 30,
            'last_completion_date' => now()->subDays(5)->toDateString(),
            'source_label' => 'Synthetic teaching scenario',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('maintenance_plans', ['code' => 'CAL-OK', 'is_active' => true]);
        $this->assertDatabaseHas('audit_events', ['action' => 'maintenance_plan.created']);
    }

    public function test_viewer_cannot_access_audit_trail(): void
    {
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)->get(route('audit.index'))->assertForbidden();
    }

    public function test_plan_update_cannot_change_the_closure_baseline(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->create();
        $baseline = now()->subDays(10)->toDateString();
        $plan = MaintenancePlan::factory()->for($asset)->calendar(30)->create([
            'code' => 'CAL-IMMUTABLE',
            'last_completion_date' => $baseline,
        ]);

        $this->actingAs($chief)->put(route('plans.update', $plan), [
            'asset_id' => $asset->id,
            'code' => 'CAL-IMMUTABLE',
            'task' => 'Revised synthetic task wording',
            'trigger_type' => 'calendar',
            'interval_days' => 45,
            'last_completion_date' => now()->subDay()->toDateString(),
            'is_active' => 1,
        ])->assertRedirect();

        $fresh = $plan->fresh();
        $this->assertSame($baseline, $fresh->last_completion_date->toDateString());
        $this->assertSame(45, $fresh->interval_days);
    }
}
