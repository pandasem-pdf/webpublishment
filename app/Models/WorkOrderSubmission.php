<?php

namespace App\Models;

use Database\Factories\WorkOrderSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'work_order_id', 'submitted_by', 'actual_completion_date',
    'actual_completion_hours', 'completion_evidence', 'submitted_at',
    'returned_at', 'returned_by', 'return_reason',
    'approved_at', 'approved_by',
])]
class WorkOrderSubmission extends Model
{
    /** @use HasFactory<WorkOrderSubmissionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actual_completion_date' => 'date',
            'actual_completion_hours' => 'decimal:2',
            'submitted_at' => 'datetime',
            'returned_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
