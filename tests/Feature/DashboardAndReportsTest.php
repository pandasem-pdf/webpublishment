<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\SpareItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_due_and_overdue_once_per_plan(): void
    {
        $user = User::factory()->chiefEngineer()->create();

        MaintenancePlan::factory()->for(Asset::factory())->calendar(30)->create([
            'code' => 'CAL-DUE',
            'last_completion_date' => now()->subDays(30)->toDateString(),
        ]);

        MaintenancePlan::factory()->for(Asset::factory())->calendar(30)->create([
            'code' => 'CAL-OVERDUE',
            'last_completion_date' => now()->subDays(31)->toDateString(),
        ]);

        $dualAsset = Asset::factory()->metered()->create();
        MeterReading::factory()->for($dualAsset)->create(['hours' => 1100, 'recorded_at' => now()->subHour()]);
        MaintenancePlan::factory()->for($dualAsset)->dual(30, 100, 1000)->create([
            'code' => 'DUAL-BOTH',
            'last_completion_date' => now()->subDays(30)->toDateString(),
        ]);

        MaintenancePlan::factory()->for(Asset::factory())->calendar(30)->create([
            'code' => 'CAL-FUTURE',
            'last_completion_date' => now()->subDay()->toDateString(),
        ]);

        $incompleteAsset = Asset::factory()->metered()->create();
        MeterReading::factory()->for($incompleteAsset)->create(['hours' => 1500, 'recorded_at' => now()->subHour()]);
        MaintenancePlan::factory()->for($incompleteAsset)->hours(250, 1000)->create([
            'code' => 'HRS-INCOMPLETE',
            'last_completion_hours' => null,
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('counts', function (array $counts): bool {
                return $counts['plans'] === 5
                    && $counts['due'] === 3
                    && $counts['overdue'] === 1
                    && $counts['incomplete'] === 1;
            })
            ->assertSee('Maintenance due schedule');
    }

    public function test_due_register_csv_uses_authoritative_due_calculation(): void
    {
        $user = User::factory()->chiefEngineer()->create();
        MaintenancePlan::factory()->for(Asset::factory())->calendar(30)->create([
            'code' => 'CAL-CSV',
            'last_completion_date' => now()->subDays(30)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('reports.due'))->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Plan,"Asset code",Asset,Task,Trigger,"Due date"', $content);
        $this->assertStringContainsString('CAL-CSV', $content);
        $this->assertStringContainsString('due', $content);
    }

    public function test_work_order_and_stock_csv_exports_are_available_to_viewer(): void
    {
        $viewer = User::factory()->viewer()->create();
        SpareItem::factory()->create(['code' => 'SP-CSV', 'quantity_on_hand' => 1, 'reorder_level' => 5]);

        $this->actingAs($viewer)->get(route('reports.work-orders'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $stock = $this->actingAs($viewer)->get(route('reports.stock'))->assertOk();
        $this->assertStringContainsString('SP-CSV', $stock->streamedContent());
        $this->assertStringContainsString('reorder', $stock->streamedContent());
    }

    public function test_reports_page_renders(): void
    {
        $user = User::factory()->viewer()->create();

        $this->actingAs($user)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Maintenance due register');
    }
}
