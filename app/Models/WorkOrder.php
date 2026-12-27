<?php

namespace App\Models;

use App\Enums\WorkOrderState;
use Database\Factories\WorkOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'plan_id', 'reference', 'state', 'assigned_to', 'created_by',
    'started_at', 'started_by', 'submitted_at', 'submitted_by',
    'actual_completion_date', 'actual_completion_hours', 'completion_evidence',
    'returned_at', 'returned_by', 'return_reason',
    'approved_at', 'approved_by', 'closed_by', 'closure_notes',
])]
class WorkOrder extends Model
{
    /** @use HasFactory<WorkOrderFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => WorkOrderState::class,
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'actual_completion_date' => 'date',
            'actual_completion_hours' => 'decimal:2',
            'returned_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class, 'plan_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(WorkOrderSubmission::class);
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(WorkOrderSubmission::class)->latestOfMany();
    }

    /** @param Builder<WorkOrder> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('state', [
            WorkOrderState::Open->value,
            WorkOrderState::InProgress->value,
            WorkOrderState::Submitted->value,
        ]);
    }

    /**
     * Restrict a query to the work orders a user may see. Chiefs and viewers
     * see every order; technicians only see orders assigned to themselves.
     *
     * @param  Builder<WorkOrder>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isTechnician()) {
            $query->where('assigned_to', $user->getKey());
        }
    }

    public function isActive(): bool
    {
        return $this->state->isActive();
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assigned_to === $user->id;
    }
}
