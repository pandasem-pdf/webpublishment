<?php

namespace App\Models;

use Database\Factories\SpareItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'description', 'unit', 'quantity_on_hand', 'reorder_level', 'is_active'])]
class SpareItem extends Model
{
    /** @use HasFactory<SpareItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'decimal:2',
            'reorder_level' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(SpareMovement::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->quantity_on_hand <= (float) $this->reorder_level;
    }

    public function stockLabel(): string
    {
        return number_format((float) $this->quantity_on_hand, 2).' '.$this->unit;
    }
}
