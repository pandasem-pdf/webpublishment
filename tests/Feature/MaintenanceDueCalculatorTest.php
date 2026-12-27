<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Services\MaintenanceDueCalculator;
use App\Support\DueEvaluation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceDueCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private MaintenanceDueCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = app(MaintenanceDueCalculator::class);
    }

    public function test_calendar_plan_is_not_due_before_due_date(): void
    {
        $plan = $this->calendarPlan('2026-11-01');

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-11-30'));

        $this->assertSame('not_due', $result->state->value);
        $this->assertSame('2026-12-01', $result->dueDate?->toDateString());
    }

    public function test_calendar_plan_is_due_at_the_date_boundary(): void
    {
        $plan = $this->calendarPlan('2026-11-01');

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-12-01'));

        $this->assertSame('due', $result->state->value);
        $this->assertSame(0, $result->daysUntilDue);
    }

    public function test_calendar_plan_is_overdue_one_day_after_boundary(): void
    {
        $plan = $this->calendarPlan('2026-11-01');

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-12-02'));

        $this->assertSame('overdue', $result->state->value);
        $this->assertSame(-1, $result->daysUntilDue);
    }

    public function test_hours_plan_boundaries_at_1449_1450_and_1451(): void
    {
        $plan = $this->hoursPlan(1200, 250);

        $this->assertSame('not_due', $this->evaluate($plan, CarbonImmutable::parse('2026-11-20'), 1449)->state->value);
        $this->assertSame('due', $this->evaluate($plan, CarbonImmutable::parse('2026-11-20'), 1450)->state->value);
        $this->assertSame('overdue', $this->evaluate($plan, CarbonImmutable::parse('2026-11-20'), 1451)->state->value);
    }

    public function test_dual_plan_is_due_when_hours_threshold_reached_before_date(): void
    {
        $plan = $this->dualPlan('2026-11-01', 1200, 250);

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-11-20'), 1450);

        $this->assertSame('due', $result->state->value);
        $this->assertSame('hours', $result->triggerCause);
    }

    public function test_dual_plan_is_due_when_date_threshold_reached_before_hours(): void
    {
        $plan = $this->dualPlan('2026-11-01', 1200, 250);

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-12-01'), 1400);

        $this->assertSame('due', $result->state->value);
        $this->assertSame('calendar', $result->triggerCause);
    }

    public function test_dual_plan_is_due_once_when_both_thresholds_reached(): void
    {
        $plan = $this->dualPlan('2026-11-01', 1200, 250);

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-12-01'), 1450);

        $this->assertSame('due', $result->state->value);
        $this->assertSame('both', $result->triggerCause);
    }

    public function test_dual_plan_keeps_known_calendar_due_when_meter_reading_missing(): void
    {
        $plan = $this->dualPlan('2026-11-01', 1200, 250);
        $plan->asset->meterReadings()->delete();

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-12-01'), null);

        $this->assertSame('due', $result->state->value);
        $this->assertSame('calendar', $result->triggerCause);
        $this->assertNotEmpty($result->warnings);
    }

    public function test_missing_hours_baseline_is_incomplete_not_zero(): void
    {
        $plan = $this->hoursPlan(1200, 250);
        $plan->update(['last_completion_hours' => null]);

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-11-20'), 1400);

        $this->assertSame('incomplete', $result->state->value);
        $this->assertNotEmpty($result->warnings);
    }

    public function test_missing_meter_reading_makes_hours_check_incomplete(): void
    {
        $plan = $this->hoursPlan(1200, 250);
        $plan->asset->meterReadings()->delete();

        $result = $this->evaluate($plan, CarbonImmutable::parse('2026-11-20'), null);

        $this->assertSame('incomplete', $result->state->value);
        $this->assertStringContainsString('meter reading', implode(' ', $result->warnings));
    }

    private function calendarPlan(string $baseline): MaintenancePlan
    {
        $asset = Asset::factory()->create(['uses_running_hours' => false]);

        return MaintenancePlan::factory()->for($asset)->calendar(30)->create([
            'last_completion_date' => $baseline,
        ]);
    }

    private function hoursPlan(float $baseline, float $interval): MaintenancePlan
    {
        $asset = Asset::factory()->metered()->create();

        return MaintenancePlan::factory()->for($asset)->hours($interval, $baseline)->create();
    }

    private function dualPlan(string $baseline, float $hoursBaseline, float $intervalHours): MaintenancePlan
    {
        $asset = Asset::factory()->metered()->create();

        return MaintenancePlan::factory()->for($asset)->dual(30, $intervalHours, $hoursBaseline)->create([
            'last_completion_date' => $baseline,
        ]);
    }

    private function evaluate(MaintenancePlan $plan, CarbonImmutable $today, ?float $currentHours = null): DueEvaluation
    {
        return $this->calculator->evaluate($plan->fresh(['asset.latestMeterReading']), $currentHours, $today);
    }
}
