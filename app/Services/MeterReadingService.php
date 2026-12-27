<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\MeterReading;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MeterReadingService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function record(
        Asset $asset,
        float $hours,
        CarbonImmutable $recordedAt,
        User $actor,
        ?string $notes = null,
    ): MeterReading {
        if (! $asset->uses_running_hours) {
            throw ValidationException::withMessages([
                'hours' => 'This asset is not configured to use a running-hour meter.',
            ]);
        }

        return DB::transaction(function () use ($asset, $hours, $recordedAt, $actor, $notes): MeterReading {
            $previous = MeterReading::query()
                ->where('asset_id', $asset->getKey())
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($previous !== null) {
                if ($hours < (float) $previous->hours) {
                    throw ValidationException::withMessages([
                        'hours' => 'The cumulative reading cannot be lower than the previous reading of '
                            .number_format((float) $previous->hours, 2).' hours. Use a documented correction workflow.',
                    ]);
                }

                if ($recordedAt->lessThan($previous->recorded_at)) {
                    throw ValidationException::withMessages([
                        'recorded_at' => 'The reading time cannot be earlier than the previous reading.',
                    ]);
                }
            }

            $reading = MeterReading::create([
                'asset_id' => $asset->getKey(),
                'hours' => $hours,
                'recorded_at' => $recordedAt,
                'recorded_by' => $actor->getKey(),
                'notes' => $notes,
            ]);

            $this->auditLogger->log('meter_reading.recorded', $reading, [
                'asset_code' => $asset->code,
                'hours' => $hours,
                'previous_hours' => $previous ? (float) $previous->hours : null,
                'recorded_at' => $recordedAt->toIso8601String(),
            ], null, $actor);

            return $reading;
        });
    }
}
