<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMeterReadingRequest;
use App\Models\Asset;
use App\Models\MeterReading;
use App\Services\MeterReadingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MeterReadingController extends Controller
{
    public function store(
        Asset $asset,
        StoreMeterReadingRequest $request,
        MeterReadingService $service,
    ): RedirectResponse {
        Gate::authorize('create', MeterReading::class);
        Gate::authorize('view', $asset);

        $recordedAt = CarbonImmutable::parse(
            (string) $request->input('recorded_at'),
            config('app.timezone'),
        );

        $service->record(
            $asset,
            (float) $request->input('hours'),
            $recordedAt,
            $request->user(),
            $request->input('notes'),
        );

        return redirect()->route('assets.show', $asset)->with('status', 'Meter reading recorded.');
    }
}
