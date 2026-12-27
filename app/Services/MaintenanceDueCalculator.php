<?php

namespace App\Services;

use App\Enums\DueState;
use App\Enums\TriggerType;
use App\Models\MaintenancePlan;
use App\Support\DueEvaluation;
use Carbon\CarbonImmutable;

class MaintenanceDueCalculator
{
    /**
     * Evaluate a maintenance plan against the project rules.
     *
     * Calendar: due when today >= baseline date + interval days.
     * Hours: due when current reading >= baseline hours + interval hours.
     * Dual: due when either threshold is reached (OR, never AND).
     */
    public function evaluate(
        MaintenancePlan $plan,
        ?float $currentHours = null,
        ?CarbonImmutable $today = null,
    ): DueEvaluation {
        $today ??= CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $today = $today->startOfDay();
        $currentHours ??= $plan->asset?->currentHours();

        $warnings = [];
        $calendar = $this->calendarEvaluation($plan, $today);
        $hours = $this->hoursEvaluation($plan, $currentHours);

        if ($plan->trigger_type === TriggerType::Calendar) {
            if ($calendar['state'] === DueState::Incomplete) {
                $warnings[] = 'Calendar baseline date or interval is incomplete.';
            }

            return new DueEvaluation(
                state: $calendar['state'],
                dueDate: $calendar['due_date'],
                hoursDueAt: null,
                calendarState: $calendar['state'],
                currentHours: $currentHours,
                daysUntilDue: $calendar['days_until'],
                warnings: $warnings,
                triggerCause: $calendar['state'] === DueState::Incomplete ? 'calendar_incomplete' : 'calendar',
            );
        }

        if ($plan->trigger_type === TriggerType::Hours) {
            if ($hours['state'] === DueState::Incomplete) {
                $warnings[] = $hours['warning'] ?? 'Running-hours baseline or meter reading is incomplete.';
            }

            return new DueEvaluation(
                state: $hours['state'],
                hoursDueAt: $hours['due_at'],
                hoursState: $hours['state'],
                currentHours: $currentHours,
                hoursUntilDue: $hours['hours_until'],
                warnings: $warnings,
                triggerCause: $hours['state'] === DueState::Incomplete ? 'hours_incomplete' : 'hours',
            );
        }

        /*
         * Dual trigger. A known due/overdue calendar result must remain visible
         * even when the meter reading is missing.
         */
        $calendarState = $calendar['state'];
        $hoursState = $hours['state'];

        if ($calendarState === DueState::Incomplete) {
            $warnings[] = 'Calendar baseline date or interval is incomplete.';
        }
        if ($hoursState === DueState::Incomplete) {
            $warnings[] = $hours['warning'] ?? 'Running-hours baseline or meter reading is incomplete.';
        }

        $calendarDue = $calendarState === DueState::Due || $calendarState === DueState::Overdue;
        $hoursDue = $hoursState === DueState::Due || $hoursState === DueState::Overdue;
        $calendarOverdue = $calendarState === DueState::Overdue;
        $hoursOverdue = $hoursState === DueState::Overdue;

        $state = match (true) {
            $calendarOverdue || $hoursOverdue => DueState::Overdue,
            $calendarDue || $hoursDue => DueState::Due,
            $calendarState === DueState::NotDue && $hoursState === DueState::NotDue => DueState::NotDue,
            default => DueState::Incomplete,
        };

        $triggerCause = match (true) {
            $calendarDue && $hoursDue => 'both',
            $calendarDue => 'calendar',
            $hoursDue => 'hours',
            $state === DueState::Incomplete && $calendarState === DueState::Incomplete && $hoursState !== DueState::Incomplete => 'calendar_incomplete',
            $state === DueState::Incomplete && $hoursState === DueState::Incomplete && $calendarState !== DueState::Incomplete => 'hours_incomplete',
            $state === DueState::Incomplete => 'hours_incomplete',
            default => null,
        };

        return new DueEvaluation(
            state: $state,
            dueDate: $calendar['due_date'],
            hoursDueAt: $hours['due_at'],
            calendarState: $calendarState,
            hoursState: $hoursState,
            currentHours: $currentHours,
            daysUntilDue: $calendar['days_until'],
            hoursUntilDue: $hours['hours_until'],
            triggerCause: $triggerCause,
            warnings: $warnings,
        );
    }

    /**
     * @return array{state: DueState, due_date: CarbonImmutable|null, days_until: int|null}
     */
    private function calendarEvaluation(MaintenancePlan $plan, CarbonImmutable $today): array
    {
        if ($plan->interval_days === null || $plan->last_completion_date === null) {
            return ['state' => DueState::Incomplete, 'due_date' => null, 'days_until' => null];
        }

        $dueDate = CarbonImmutable::parse($plan->last_completion_date)->startOfDay()
            ->addDays($plan->interval_days);

        $daysUntil = $today->diffInDays($dueDate, false);

        $state = match (true) {
            $today->lessThan($dueDate) => DueState::NotDue,
            $today->equalTo($dueDate) => DueState::Due,
            default => DueState::Overdue,
        };

        return ['state' => $state, 'due_date' => $dueDate, 'days_until' => (int) $daysUntil];
    }

    /**
     * @return array{state: DueState, due_at: float|null, hours_until: float|null, warning: string|null}
     */
    private function hoursEvaluation(MaintenancePlan $plan, ?float $currentHours): array
    {
        if ($plan->interval_hours === null || $plan->last_completion_hours === null) {
            return [
                'state' => DueState::Incomplete,
                'due_at' => null,
                'hours_until' => null,
                'warning' => 'Running-hours baseline or interval is incomplete.',
            ];
        }

        $dueAt = round((float) $plan->last_completion_hours + (float) $plan->interval_hours, 2);

        if ($currentHours === null) {
            return [
                'state' => DueState::Incomplete,
                'due_at' => $dueAt,
                'hours_until' => null,
                'warning' => 'No current meter reading has been recorded; the hours check is incomplete.',
            ];
        }

        $state = match (true) {
            $currentHours < $dueAt => DueState::NotDue,
            abs($currentHours - $dueAt) < 0.005 => DueState::Due,
            default => DueState::Overdue,
        };

        return [
            'state' => $state,
            'due_at' => $dueAt,
            'hours_until' => round($dueAt - $currentHours, 2),
            'warning' => null,
        ];
    }
}
