<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\WorkOrderState;
use App\Http\Requests\AssignWorkOrderRequest;
use App\Http\Requests\CloseWorkOrderRequest;
use App\Http\Requests\ReturnWorkOrderRequest;
use App\Http\Requests\StoreWorkOrderRequest;
use App\Http\Requests\SubmitWorkOrderRequest;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\MaintenanceDueCalculator;
use App\Services\WorkOrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', WorkOrder::class);

        $user = $request->user();

        $orders = WorkOrder::query()
            ->with(['plan.asset', 'assignee'])
            ->when($user->isTechnician(), fn ($query) => $query->where('assigned_to', $user->getKey()))
            ->when($request->filled('state'), fn ($query) => $query->where('state', $request->string('state')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(fn ($inner) => $inner->where('reference', 'like', $term)
                    ->orWhereHas('plan', fn ($plan) => $plan->where('code', 'like', $term)->orWhere('task', 'like', $term))
                    ->orWhereHas('plan.asset', fn ($asset) => $asset->where('code', 'like', $term)->orWhere('name', 'like', $term)));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('work-orders.index', [
            'orders' => $orders,
            'states' => WorkOrderState::cases(),
        ]);
    }

    public function show(WorkOrder $workOrder, MaintenanceDueCalculator $calculator): View
    {
        Gate::authorize('view', $workOrder);

        $workOrder->load([
            'plan.asset.vessel',
            'plan.asset.latestMeterReading',
            'assignee',
            'creator',
            'starter',
            'submitter',
            'approver',
            'submissions.submitter',
        ]);

        $issueOrders = WorkOrder::query()
            ->where('state', WorkOrderState::InProgress)
            ->when(auth()->user()->isTechnician(), fn ($query) => $query->where('assigned_to', auth()->id()))
            ->orderBy('reference')
            ->get();

        return view('work-orders.show', [
            'order' => $workOrder,
            'evaluation' => $calculator->evaluate($workOrder->plan),
            'technicians' => User::query()
                ->where('role', Role::Technician)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'issueOrders' => $issueOrders,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', WorkOrder::class);

        $plans = MaintenancePlan::query()
            ->active()
            ->with(['asset.vessel'])
            ->whereDoesntHave('workOrders', fn ($query) => $query->active())
            ->orderBy('code')
            ->get();

        return view('work-orders.create', [
            'plans' => $plans,
            'technicians' => User::query()
                ->where('role', Role::Technician)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'selectedPlan' => $request->integer('plan'),
        ]);
    }

    public function store(StoreWorkOrderRequest $request, WorkOrderWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('create', WorkOrder::class);

        $plan = MaintenancePlan::query()->with('asset')->findOrFail($request->integer('plan_id'));
        $assignee = $request->filled('assigned_to')
            ? User::query()->findOrFail($request->integer('assigned_to'))
            : null;

        $order = $workflow->create($plan, $request->user(), $assignee);

        return redirect()->route('work-orders.show', $order)->with('status', 'Work order opened.');
    }

    public function start(WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('start', $workOrder);

        $workflow->start($workOrder, request()->user());

        return redirect()->route('work-orders.show', $workOrder)->with('status', 'Work started and recorded.');
    }

    public function submit(SubmitWorkOrderRequest $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('submit', $workOrder);

        $workflow->submit($workOrder, $request->user(), [
            'actual_completion_date' => (string) $request->input('actual_completion_date'),
            'actual_completion_hours' => $request->input('actual_completion_hours'),
            'completion_evidence' => (string) $request->input('completion_evidence'),
        ]);

        return redirect()->route('work-orders.show', $workOrder)->with('status', 'Work submitted for Chief Engineer review.');
    }

    public function returnToProgress(ReturnWorkOrderRequest $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('returnToProgress', $workOrder);

        $workflow->returnToProgress($workOrder, $request->user(), (string) $request->input('return_reason'));

        return redirect()->route('work-orders.show', $workOrder)->with('status', 'Work order returned with a preserved reason.');
    }

    public function close(CloseWorkOrderRequest $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('close', $workOrder);

        $workflow->close($workOrder, $request->user(), $request->input('closure_notes'));

        return redirect()->route('work-orders.show', $workOrder)->with('status', 'Work order closed and the plan baseline advanced.');
    }

    public function assign(AssignWorkOrderRequest $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('assign', $workOrder);

        $assignee = $request->filled('assigned_to')
            ? User::query()->findOrFail($request->integer('assigned_to'))
            : null;

        $workflow->assign($workOrder, $request->user(), $assignee);

        return redirect()->route('work-orders.show', $workOrder)->with('status', 'Assignment updated.');
    }
}
