<?php

namespace App\Http\Controllers;

use App\Enums\WorkOrderState;
use App\Http\Requests\StoreSpareItemRequest;
use App\Http\Requests\UpdateSpareItemRequest;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use App\Services\AuditLogger;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SpareItemController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SpareItem::class);

        $spares = SpareItem::query()
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(fn ($inner) => $inner->where('code', 'like', $term)
                    ->orWhere('description', 'like', $term));
            })
            ->when($request->boolean('low'), fn ($query) => $query->whereColumn('quantity_on_hand', '<=', 'reorder_level'))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('spares.index', ['spares' => $spares]);
    }

    public function show(SpareItem $spareItem): View
    {
        Gate::authorize('view', $spareItem);

        $spareItem->load(['movements' => fn ($query) => $query->with(['actor', 'workOrder'])->latest('occurred_at')->latest('id')]);

        $issueOrders = WorkOrder::query()
            ->where('state', WorkOrderState::InProgress)
            ->when(auth()->user()->isTechnician(), fn ($query) => $query->where('assigned_to', auth()->id()))
            ->with('plan.asset')
            ->orderBy('reference')
            ->get();

        return view('spares.show', [
            'spare' => $spareItem,
            'issueOrders' => $issueOrders,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', SpareItem::class);

        return view('spares.form', ['spare' => new SpareItem(['is_active' => true, 'quantity_on_hand' => 0, 'reorder_level' => 0])]);
    }

    public function store(
        StoreSpareItemRequest $request,
        AuditLogger $auditLogger,
        StockService $stockService,
    ): RedirectResponse {
        Gate::authorize('create', SpareItem::class);

        $data = $request->validated();
        $openingQuantity = (float) $data['quantity_on_hand'];
        $data['quantity_on_hand'] = 0;

        $spare = DB::transaction(function () use ($request, $data, $openingQuantity, $auditLogger, $stockService): SpareItem {
            $spare = SpareItem::create($data + [
                'is_active' => $request->boolean('is_active', true),
            ]);

            $auditLogger->log('spare_item.created', $spare, [
                'code' => $spare->code,
                'opening_quantity' => $openingQuantity,
            ]);

            if ($openingQuantity > 0) {
                $stockService->adjust(
                    $spare,
                    $openingQuantity,
                    $request->user(),
                    'Opening stock balance recorded at item creation.',
                );
            }

            return $spare;
        });

        return redirect()->route('spares.show', $spare)->with('status', 'Spare item created with traceable opening stock.');
    }

    public function edit(SpareItem $spareItem): View
    {
        Gate::authorize('update', $spareItem);

        return view('spares.form', ['spare' => $spareItem]);
    }

    public function update(UpdateSpareItemRequest $request, SpareItem $spareItem, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('update', $spareItem);

        $spareItem->fill($request->validated() + [
            'is_active' => $request->boolean('is_active', true),
        ]);
        $changes = collect($spareItem->getDirty())->except(['updated_at', 'quantity_on_hand'])->all();
        $spareItem->save();

        if ($changes !== []) {
            $auditLogger->log('spare_item.updated', $spareItem, $changes);
        }

        return redirect()->route('spares.show', $spareItem)->with('status', 'Spare item updated.');
    }
}
