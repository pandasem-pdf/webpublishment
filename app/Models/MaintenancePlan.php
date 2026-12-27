<?php

namespace App\Models;

use App\Enums\TriggerType;
use Database\Factories\MaintenancePlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'asset_id', 'code', 'task', 'trigger_type', 'interval_days',
    'interval_hours', 'last_completion_date', 'last_completion_hours',
    'source_label', 'notes', 'is_active', 'created_by',
])]
class MaintenancePlan extends Model
{
    /** @use HasFactory<MaintenancePlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger_type' => TriggerType::class,
            'interval_days' => 'integer',
            'interval_hours' => 'decimal:2',
            'last_completion_date' => 'date',
            'last_completion_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'plan_id');
    }

    public function activeWorkOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class, 'plan_id')
            ->whereIn('state', ['open', 'in_progress', 'submitted']);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @param Builder<MaintenancePlan> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
