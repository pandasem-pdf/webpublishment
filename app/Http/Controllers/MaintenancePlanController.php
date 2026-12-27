<?php

namespace App\Http\Controllers;

use App\Enums\TriggerType;
use App\Http\Requests\StoreMaintenancePlanRequest;
use App\Http\Requests\UpdateMaintenancePlanRequest;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Services\AuditLogger;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MaintenancePlanController extends Controller
{
    public function index(Request $request, MaintenanceDueCalculator $calculator): View
    {
        Gate::authorize('viewAny', MaintenancePlan::class);

        $plans = MaintenancePlan::query()
            ->with([
                'asset.vessel',
                'asset.latestMeterReading',
                'activeWorkOrder' => fn ($query) => $query->visibleTo($request->user()),
            ])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(fn ($inner) => $inner->where('code', 'like', $term)
                    ->orWhere('task', 'like', $term)
                    ->orWhereHas('asset', fn ($asset) => $asset->where('name', 'like', $term)->orWhere('code', 'like', $term)));
            })
            ->when($request->filled('trigger'), fn ($query) => $query->where('trigger_type', $request->string('trigger')))
            ->when($request->filled('active'), fn ($query) => $query->where('is_active', $request->boolean('active')))
            ->orderBy('code')
            ->get();

        $rows = $plans->map(fn (MaintenancePlan $plan): array => [
            'plan' => $plan,
            'evaluation' => $calculator->evaluate($plan),
        ]);

        if ($request->filled('due')) {
            $wanted = $request->string('due')->toString();
            $rows = $rows->filter(fn (array $row): bool => $row['evaluation']->state->value === $wanted);
        }

        return view('plans.index', [
            'rows' => $rows->values(),
            'triggers' => TriggerType::cases(),
        ]);
    }

    public function show(MaintenancePlan $maintenancePlan, MaintenanceDueCalculator $calculator): View
    {
        Gate::authorize('view', $maintenancePlan);

        $maintenancePlan->load([
            'asset.vessel',
            'asset.latestMeterReading',
            'createdBy',
            'activeWorkOrder' => fn ($query) => $query->visibleTo(auth()->user()),
            'workOrders' => fn ($query) => $query
                ->visibleTo(auth()->user())
                ->with(['assignee', 'creator'])
                ->latest(),
        ]);

        return view('plans.show', [
            'plan' => $maintenancePlan,
            'evaluation' => $calculator->evaluate($maintenancePlan),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', MaintenancePlan::class);

        return view('plans.form', [
            'plan' => new MaintenancePlan([
                'trigger_type' => TriggerType::Calendar,
                'is_active' => true,
                'asset_id' => $request->integer('asset'),
                'source_label' => 'Synthetic teaching scenario',
            ]),
            'assets' => Asset::query()->with('vessel')->orderBy('code')->get(),
            'triggers' => TriggerType::cases(),
        ]);
    }

    public function store(StoreMaintenancePlanRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', MaintenancePlan::class);

        $data = $request->validated();
        $data['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
        $plan = MaintenancePlan::create($this->payload($data) + [
            'created_by' => $request->user()->getKey(),
        ]);

        $auditLogger->log('maintenance_plan.created', $plan, [
            'code' => $plan->code,
            'trigger_type' => $plan->trigger_type->value,
        ]);

        return redirect()->route('plans.show', $plan)->with('status', 'Maintenance plan created.');
    }

    public function edit(MaintenancePlan $maintenancePlan): View
    {
        Gate::authorize('update', $maintenancePlan);

        return view('plans.form', [
            'plan' => $maintenancePlan,
            'assets' => Asset::query()->with('vessel')->orderBy('code')->get(),
            'triggers' => TriggerType::cases(),
        ]);
    }

    public function update(UpdateMaintenancePlanRequest $request, MaintenancePlan $maintenancePlan, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('update', $maintenancePlan);

        $data = $request->validated();
        $data['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $maintenancePlan->is_active;
        $data['last_completion_date'] = $maintenancePlan->last_completion_date?->toDateString();
        $data['last_completion_hours'] = $maintenancePlan->last_completion_hours;
        $maintenancePlan->fill($this->payload($data));
        $changes = collect($maintenancePlan->getDirty())->except(['updated_at'])->all();
        $maintenancePlan->save();

        if ($changes !== []) {
            $auditLogger->log('maintenance_plan.updated', $maintenancePlan, $changes);
        }

        return redirect()->route('plans.show', $maintenancePlan)->with('status', 'Maintenance plan updated.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        $trigger = TriggerType::from((string) $data['trigger_type']);
        $data['interval_days'] = $trigger->requiresCalendar() ? ($data['interval_days'] ?? null) : null;
        $data['interval_hours'] = $trigger->requiresHours() ? ($data['interval_hours'] ?? null) : null;
        $data['last_completion_date'] = $data['last_completion_date'] ?? null;
        $data['last_completion_hours'] = $data['last_completion_hours'] ?? null;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['source_label'] = $data['source_label'] ?? 'Synthetic teaching scenario';

        return $data;
    }
}
