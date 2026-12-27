<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpareAdjustmentRequest;
use App\Http\Requests\StoreSpareMovementRequest;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SpareMovementController extends Controller
{
    public function store(
        SpareItem $spareItem,
        StoreSpareMovementRequest $request,
        StockService $stockService,
    ): RedirectResponse {
        Gate::authorize('view', $spareItem);

        $order = WorkOrder::query()->findOrFail($request->integer('work_order_id'));
        Gate::authorize('issueSpare', $order);

        $stockService->issue(
            $spareItem,
            $order,
            (float) $request->input('quantity'),
            $request->user(),
            $request->input('reason'),
        );

        return redirect()->route('spares.show', $spareItem)->with('status', 'Spare quantity issued to the work order.');
    }

    public function adjust(
        SpareItem $spareItem,
        StoreSpareAdjustmentRequest $request,
        StockService $stockService,
    ): RedirectResponse {
        Gate::authorize('adjust', $spareItem);

        $stockService->adjust(
            $spareItem,
            (float) $request->input('quantity_on_hand'),
            $request->user(),
            (string) $request->input('reason'),
        );

        return redirect()->route('spares.show', $spareItem)->with('status', 'Stock adjustment recorded.');
    }
}
