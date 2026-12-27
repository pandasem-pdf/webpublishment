<?php

namespace App\Models;

use App\Enums\SpareMovementType;
use Database\Factories\SpareMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'spare_item_id', 'work_order_id', 'type', 'quantity',
    'balance_after', 'actor_id', 'reason', 'occurred_at',
])]
class SpareMovement extends Model
{
    /** @use HasFactory<SpareMovementFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SpareMovementType::class,
            'quantity' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function spareItem(): BelongsTo
    {
        return $this->belongsTo(SpareItem::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
