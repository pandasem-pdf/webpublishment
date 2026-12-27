<?php

namespace App\Services;

use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkOrderWorkflow
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(MaintenancePlan $plan, User $actor, ?User $assignee = null): WorkOrder
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan_id' => 'The selected maintenance plan is not active.',
            ]);
        }

        if (! $plan->asset->isInService()) {
            throw ValidationException::withMessages([
                'plan_id' => 'A work order cannot be opened for an asset withdrawn from service.',
            ]);
        }

        if ($plan->activeWorkOrder()->exists()) {
            throw ValidationException::withMessages([
                'plan_id' => 'This plan already has an active work order. Close or complete it before opening another.',
            ]);
        }

        try {
            return DB::transaction(function () use ($plan, $actor, $assignee): WorkOrder {
                MaintenancePlan::query()->whereKey($plan->getKey())->lockForUpdate()->firstOrFail();

                if (WorkOrder::query()->where('plan_id', $plan->getKey())->active()->exists()) {
                    throw ValidationException::withMessages([
                        'plan_id' => 'This plan already has an active work order.',
                    ]);
                }

                $order = WorkOrder::create([
                    'plan_id' => $plan->getKey(),
                    'reference' => $this->nextReference(),
                    'state' => WorkOrderState::Open,
                    'assigned_to' => $assignee?->getKey(),
                    'created_by' => $actor->getKey(),
                ]);

                $this->auditLogger->log('work_order.created', $order, [
                    'plan_code' => $plan->code,
                    'asset_code' => $plan->asset->code,
                    'assigned_to' => $assignee?->name,
                ], null, $actor);

                return $order;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'plan_id' => 'Another request opened a work order for this plan at the same time. The existing order was kept.',
            ]);
        }
    }

    public function assign(WorkOrder $order, User $actor, ?User $assignee): WorkOrder
    {
        return DB::transaction(function () use ($order, $actor, $assignee): WorkOrder {
            $locked = $this->lock($order);

            if (! $locked->isActive()) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'A closed work order cannot be reassigned.',
                ]);
            }

            $previous = $locked->assigned_to;
            $locked->update(['assigned_to' => $assignee?->getKey()]);

            $this->auditLogger->log('work_order.assigned', $locked, [
                'from' => $previous,
                'to' => $assignee?->getKey(),
                'assignee' => $assignee?->name,
            ], null, $actor);

            return $locked->refresh();
        });
    }

    public function start(WorkOrder $order, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($order, $actor): WorkOrder {
            $locked = $this->lock($order);

            if ($locked->state !== WorkOrderState::Open) {
                throw ValidationException::withMessages([
                    'state' => 'Only an open work order can be started.',
                ]);
            }

            $locked->update([
                'state' => WorkOrderState::InProgress,
                'started_at' => now(),
                'started_by' => $actor->getKey(),
            ]);

            $this->auditLogger->log('work_order.started', $locked, [
                'from' => WorkOrderState::Open->value,
                'to' => WorkOrderState::InProgress->value,
            ], null, $actor);

            return $locked->refresh();
        });
    }

    /**
     * @param  array{actual_completion_date: string, actual_completion_hours?: float|string|null, completion_evidence: string}  $data
     */
    public function submit(WorkOrder $order, User $actor, array $data): WorkOrder
    {
        return DB::transaction(function () use ($order, $actor, $data): WorkOrder {
            $locked = $this->lock($order);

            if ($locked->state !== WorkOrderState::InProgress) {
                throw ValidationException::withMessages([
                    'state' => 'Only an in-progress work order can be submitted for approval.',
                ]);
            }

            $completion = $this->validatedCompletion($locked, $data);

            $locked->update([
                'state' => WorkOrderState::Submitted,
                'submitted_at' => now(),
                'submitted_by' => $actor->getKey(),
                'actual_completion_date' => $completion['date'],
                'actual_completion_hours' => $completion['hours'],
                'completion_evidence' => $completion['evidence'],
            ]);

            $submission = WorkOrderSubmission::create([
                'work_order_id' => $locked->getKey(),
                'submitted_by' => $actor->getKey(),
                'actual_completion_date' => $completion['date'],
                'actual_completion_hours' => $completion['hours'],
                'completion_evidence' => $completion['evidence'],
                'submitted_at' => now(),
            ]);

            $this->auditLogger->log('work_order.submitted', $locked, [
                'submission_id' => $submission->getKey(),
                'actual_completion_date' => $completion['date'],
                'actual_completion_hours' => $completion['hours'],
            ], null, $actor);

            return $locked->refresh();
        });
    }

    public function returnToProgress(WorkOrder $order, User $actor, string $reason): WorkOrder
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'return_reason' => 'A return reason is required.',
            ]);
        }

        return DB::transaction(function () use ($order, $actor, $reason): WorkOrder {
            $locked = $this->lock($order);

            if ($locked->state !== WorkOrderState::Submitted) {
                throw ValidationException::withMessages([
                    'state' => 'Only a submitted work order can be returned.',
                ]);
            }

            $submission = $locked->submissions()
                ->whereNull('returned_at')
                ->orderByDesc('submitted_at')
                ->lockForUpdate()
                ->first();

            $locked->update([
                'state' => WorkOrderState::InProgress,
                'returned_at' => now(),
                'returned_by' => $actor->getKey(),
                'return_reason' => $reason,
            ]);

            $submission?->update([
                'returned_at' => now(),
                'returned_by' => $actor->getKey(),
                'return_reason' => $reason,
            ]);

            $this->auditLogger->log('work_order.returned', $locked, [
                'submission_id' => $submission?->getKey(),
                'to' => WorkOrderState::InProgress->value,
            ], $reason, $actor);

            return $locked->refresh();
        });
    }

    public function close(WorkOrder $order, User $actor, ?string $notes = null): WorkOrder
    {
        return DB::transaction(function () use ($order, $actor, $notes): WorkOrder {
            $locked = $this->lock($order);

            if ($locked->state === WorkOrderState::Closed) {
                throw ValidationException::withMessages([
                    'state' => 'This work order is already closed; the plan baseline was not changed again.',
                ]);
            }

            if ($locked->state !== WorkOrderState::Submitted) {
                throw ValidationException::withMessages([
                    'state' => 'Only a submitted work order can be closed.',
                ]);
            }

            $completion = $this->validatedCompletion($locked, [
                'actual_completion_date' => $locked->actual_completion_date?->toDateString(),
                'actual_completion_hours' => $locked->actual_completion_hours,
                'completion_evidence' => $locked->completion_evidence,
            ]);

            /** @var MaintenancePlan $plan */
            $plan = MaintenancePlan::query()->whereKey($locked->plan_id)->lockForUpdate()->firstOrFail();
            $before = [
                'last_completion_date' => $plan->last_completion_date?->toDateString(),
                'last_completion_hours' => $plan->last_completion_hours !== null ? (float) $plan->last_completion_hours : null,
            ];

            $planChanges = [];
            if ($plan->trigger_type->requiresCalendar()) {
                $plan->last_completion_date = $completion['date'];
                $planChanges['last_completion_date'] = $completion['date'];
            }
            if ($plan->trigger_type->requiresHours()) {
                $plan->last_completion_hours = $completion['hours'];
                $planChanges['last_completion_hours'] = $completion['hours'];
            }
            $plan->save();

            $locked->update([
                'state' => WorkOrderState::Closed,
                'approved_at' => now(),
                'approved_by' => $actor->getKey(),
                'closed_by' => $actor->getKey(),
                'closure_notes' => $notes,
            ]);

            $locked->submissions()
                ->whereNull('approved_at')
                ->orderByDesc('submitted_at')
                ->first()
                ?->update([
                    'approved_at' => now(),
                    'approved_by' => $actor->getKey(),
                ]);

            $this->auditLogger->log('work_order.closed', $locked, [
                'from' => WorkOrderState::Submitted->value,
                'to' => WorkOrderState::Closed->value,
                'plan_baseline_before' => $before,
                'plan_baseline_after' => $planChanges,
                'actual_completion_date' => $completion['date'],
                'actual_completion_hours' => $completion['hours'],
            ], $notes, $actor);

            return $locked->refresh();
        });
    }

    private function lock(WorkOrder $order): WorkOrder
    {
        return WorkOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
    }

    /**
     * @param  array{actual_completion_date?: string|null, actual_completion_hours?: float|string|null, completion_evidence?: string|null}  $data
     * @return array{date: string, hours: float|null, evidence: string}
     */
    private function validatedCompletion(WorkOrder $order, array $data): array
    {
        $plan = $order->plan;
        $date = $data['actual_completion_date'] ?? null;
        $hours = $data['actual_completion_hours'] ?? null;
        $evidence = trim((string) ($data['completion_evidence'] ?? ''));

        $errors = [];

        if ($date === null || $date === '') {
            $errors['actual_completion_date'] = 'The actual completion date is required.';
        } else {
            $completionDate = CarbonImmutable::parse($date)->startOfDay();

            if ($completionDate->greaterThan(CarbonImmutable::now(config('app.timezone'))->startOfDay())) {
                $errors['actual_completion_date'] = 'The actual completion date cannot be in the future.';
            } elseif ($plan->last_completion_date !== null && $completionDate->lessThan($plan->last_completion_date->startOfDay())) {
                $errors['actual_completion_date'] = 'The actual completion date cannot be earlier than the plan baseline date of '
                    .$plan->last_completion_date->toDateString().'.';
            } elseif ($order->created_at !== null && $completionDate->lessThan($order->created_at->startOfDay())) {
                $errors['actual_completion_date'] = 'The actual completion date cannot be earlier than the work order creation date.';
            }
        }

        if ($plan->trigger_type->requiresHours()) {
            if ($hours === null || $hours === '') {
                $errors['actual_completion_hours'] = 'Actual completion hours are required for this plan.';
            } else {
                $hours = (float) $hours;
                $baseline = $plan->last_completion_hours !== null ? (float) $plan->last_completion_hours : null;
                if ($baseline !== null && $hours < $baseline) {
                    $errors['actual_completion_hours'] = 'Actual completion hours cannot be lower than the plan baseline of '
                        .number_format($baseline, 2).' hours.';
                }

                $current = $order->plan->asset->currentHours();
                if ($current !== null && $hours > $current) {
                    $errors['actual_completion_hours'] = 'Actual completion hours cannot exceed the latest meter reading of '
                        .number_format($current, 2).' hours.';
                }
            }
        } else {
            $hours = $hours === null || $hours === '' ? null : (float) $hours;
        }

        if ($evidence === '') {
            $errors['completion_evidence'] = 'Completion evidence is required.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'date' => CarbonImmutable::parse($date)->toDateString(),
            'hours' => $hours,
            'evidence' => $evidence,
        ];
    }

    private function nextReference(): string
    {
        do {
            $reference = 'WO-'.now(config('app.timezone'))->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (WorkOrder::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
