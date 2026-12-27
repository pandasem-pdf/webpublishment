<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Enums\Criticality;
use App\Enums\Role;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\User;
use App\Models\Vessel;
use App\Models\WorkOrder;
use App\Services\AuditLogger;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Asset::class);

        $assets = Asset::query()
            ->with(['vessel', 'latestMeterReading'])
            ->withCount('maintenancePlans')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(fn ($inner) => $inner->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('subsystem', 'like', $term));
            })
            ->when($request->filled('subsystem'), fn ($query) => $query->where('subsystem', $request->string('subsystem')))
            ->when($request->filled('criticality'), fn ($query) => $query->where('criticality', $request->string('criticality')))
            ->when($request->filled('status'), fn ($query) => $query->where('service_status', $request->string('status')))
            ->orderBy('code')
            ->paginate(12)
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'subsystems' => Asset::query()->distinct()->orderBy('subsystem')->pluck('subsystem'),
            'criticalities' => Criticality::cases(),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function show(Asset $asset, MaintenanceDueCalculator $calculator): View
    {
        Gate::authorize('view', $asset);

        $user = auth()->user();
        $asset->load([
            'vessel',
            'latestMeterReading.recordedBy',
            'maintenancePlans.activeWorkOrder' => fn ($query) => $query->visibleTo($user)->with('assignee'),
        ]);
        $asset->load(['meterReadings' => fn ($query) => $query->with('recordedBy')->latest('recorded_at')->latest('id')->limit(12)]);

        $plans = $asset->maintenancePlans->sortBy('code')->values();
        $evaluations = $plans->mapWithKeys(fn ($plan): array => [$plan->getKey() => $calculator->evaluate($plan)]);

        $workOrders = WorkOrder::query()
            ->visibleTo($user)
            ->whereHas('plan', fn ($query) => $query->where('asset_id', $asset->getKey()))
            ->with(['plan', 'assignee'])
            ->latest()
            ->limit(12)
            ->get();

        return view('assets.show', [
            'asset' => $asset,
            'plans' => $plans,
            'evaluations' => $evaluations,
            'workOrders' => $workOrders,
            'technicians' => User::query()->where('role', Role::Technician)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Asset::class);

        return view('assets.form', [
            'asset' => new Asset(['vessel_id' => Vessel::query()->value('id'), 'uses_running_hours' => false]),
            'vessels' => Vessel::query()->orderBy('name')->get(),
            'criticalities' => Criticality::cases(),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function store(StoreAssetRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', Asset::class);

        $asset = Asset::create($request->validated() + [
            'uses_running_hours' => $request->boolean('uses_running_hours'),
        ]);

        $auditLogger->log('asset.created', $asset, ['code' => $asset->code, 'name' => $asset->name]);

        return redirect()->route('assets.show', $asset)->with('status', 'Asset created.');
    }

    public function edit(Asset $asset): View
    {
        Gate::authorize('update', $asset);

        return view('assets.form', [
            'asset' => $asset,
            'vessels' => Vessel::query()->orderBy('name')->get(),
            'criticalities' => Criticality::cases(),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('update', $asset);

        $asset->fill($request->validated() + [
            'uses_running_hours' => $request->boolean('uses_running_hours'),
        ]);
        $changes = collect($asset->getDirty())->except(['updated_at'])->all();
        $asset->save();

        if ($changes !== []) {
            $auditLogger->log('asset.updated', $asset, $changes);
        }

        return redirect()->route('assets.show', $asset)->with('status', 'Asset updated.');
    }
}
