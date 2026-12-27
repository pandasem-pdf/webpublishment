<?php

namespace App\Http\Controllers;

use App\Enums\WorkOrderState;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use App\Services\MaintenanceDueCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MaintenanceDueCalculator $calculator): View
    {
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $user = $request->user();

        $plans = MaintenancePlan::query()
            ->active()
            ->with([
                'asset.vessel',
                'asset.latestMeterReading',
                'activeWorkOrder' => fn ($query) => $query->visibleTo($user)->with('assignee'),
            ])
            ->orderBy('code')
            ->get();

        $evaluations = $plans->mapWithKeys(fn (MaintenancePlan $plan): array => [
            $plan->getKey() => $calculator->evaluate($plan, null, $today),
        ]);

        $planRows = $plans->map(fn (MaintenancePlan $plan): array => [
            'plan' => $plan,
            'evaluation' => $evaluations[$plan->getKey()],
        ])->sortBy(fn (array $row): array => [
            match ($row['evaluation']->state->value) {
                'overdue' => 0,
                'due' => 1,
                'incomplete' => 2,
                default => 3,
            },
            $row['plan']->code,
        ])->values();

        $activeOrdersQuery = WorkOrder::query()->active()->with(['plan.asset', 'assignee']);

        if ($user->isTechnician()) {
            $activeOrdersQuery->where('assigned_to', $user->getKey());
        }

        $activeOrders = $activeOrdersQuery->latest()->limit(6)->get();

        $visibleOrders = fn () => WorkOrder::query()->visibleTo($user);

        $counts = [
            'assets' => Asset::query()->count(),
            'plans' => $plans->count(),
            'due' => $evaluations->filter(fn ($evaluation): bool => $evaluation->needsAttention())->count(),
            'overdue' => $evaluations->filter(fn ($evaluation): bool => $evaluation->state->value === 'overdue')->count(),
            'incomplete' => $evaluations->filter(fn ($evaluation): bool => $evaluation->isIncomplete())->count(),
            'open_orders' => $visibleOrders()->where('state', WorkOrderState::Open)->count(),
            'in_progress_orders' => $visibleOrders()->where('state', WorkOrderState::InProgress)->count(),
            'submitted_orders' => $visibleOrders()->where('state', WorkOrderState::Submitted)->count(),
            'low_stock' => SpareItem::query()->whereColumn('quantity_on_hand', '<=', 'reorder_level')->count(),
        ];

        $lowStock = SpareItem::query()
            ->whereColumn('quantity_on_hand', '<=', 'reorder_level')
            ->orderBy('quantity_on_hand')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'today' => $today,
            'planRows' => $planRows,
            'counts' => $counts,
            'activeOrders' => $activeOrders,
            'lowStock' => $lowStock,
        ]);
    }
}
