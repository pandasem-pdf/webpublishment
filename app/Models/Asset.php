<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\Criticality;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'vessel_id', 'code', 'name', 'subsystem', 'location',
    'criticality', 'service_status', 'uses_running_hours', 'notes',
])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criticality' => Criticality::class,
            'service_status' => AssetStatus::class,
            'uses_running_hours' => 'boolean',
        ];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function maintenancePlans(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function latestMeterReading(): HasOne
    {
        return $this->hasOne(MeterReading::class)->latestOfMany('recorded_at');
    }

    public function currentHours(): ?float
    {
        $reading = $this->relationLoaded('latestMeterReading')
            ? $this->latestMeterReading
            : $this->latestMeterReading()->first();

        return $reading?->hours !== null ? (float) $reading->hours : null;
    }

    public function isInService(): bool
    {
        return $this->service_status === AssetStatus::InService;
    }
}
