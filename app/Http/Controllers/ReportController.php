<?php

namespace App\Http\Controllers;

use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, MaintenanceDueCalculator $calculator): View
    {
        $plans = MaintenancePlan::query()
            ->with([
                'asset.vessel',
                'asset.latestMeterReading',
                'activeWorkOrder' => fn ($query) => $query->visibleTo($request->user()),
            ])
            ->orderBy('code')
            ->get();

        return view('reports.index', [
            'rows' => $plans->map(fn (MaintenancePlan $plan): array => [
                'plan' => $plan,
                'evaluation' => $calculator->evaluate($plan),
            ]),
            'states' => WorkOrderState::cases(),
        ]);
    }

    public function dueCsv(Request $request, MaintenanceDueCalculator $calculator): StreamedResponse
    {
        $plans = MaintenancePlan::query()
            ->active()
            ->with([
                'asset.vessel',
                'asset.latestMeterReading',
                'activeWorkOrder' => fn ($query) => $query->visibleTo($request->user()),
            ])
            ->orderBy('code')
            ->get();

        $rows = $plans->map(function (MaintenancePlan $plan) use ($calculator): array {
            $evaluation = $calculator->evaluate($plan);

            return [
                $plan->code,
                $plan->asset->code,
                $plan->asset->name,
                $plan->task,
                $plan->trigger_type->value,
                $evaluation->dueDate?->toDateString(),
                $evaluation->hoursDueAt !== null ? number_format($evaluation->hoursDueAt, 2, '.', '') : '',
                $evaluation->currentHours !== null ? number_format($evaluation->currentHours, 2, '.', '') : '',
                $evaluation->state->value,
                $evaluation->triggerLabel(),
                $plan->activeWorkOrder?->reference ?? '',
            ];
        });

        return $this->csv('maintenance-due-'.now()->format('Ymd').'.csv', [
            'Plan', 'Asset code', 'Asset', 'Task', 'Trigger', 'Due date', 'Hours due at',
            'Current hours', 'Due state', 'Cause', 'Active work order',
        ], $rows);
    }

    public function workOrdersCsv(Request $request): StreamedResponse
    {
        $orders = WorkOrder::query()
            ->visibleTo($request->user())
            ->with(['plan.asset', 'assignee'])
            ->orderBy('reference')
            ->get();

        $rows = $orders->map(fn (WorkOrder $order): array => [
            $order->reference,
            $order->plan->code,
            $order->plan->asset->code,
            $order->plan->task,
            $order->state->value,
            $order->assignee?->name ?? '',
            $order->actual_completion_date?->toDateString() ?? '',
            $order->actual_completion_hours !== null ? number_format((float) $order->actual_completion_hours, 2, '.', '') : '',
            $order->approved_at?->toDateTimeString() ?? '',
            $order->return_reason ?? '',
        ]);

        return $this->csv('work-order-register-'.now()->format('Ymd').'.csv', [
            'Reference', 'Plan', 'Asset', 'Task', 'State', 'Assignee',
            'Actual completion date', 'Actual hours', 'Approved at', 'Return reason',
        ], $rows);
    }

    public function stockCsv(): StreamedResponse
    {
        $spares = SpareItem::query()->orderBy('code')->get();

        $rows = $spares->map(fn (SpareItem $spare): array => [
            $spare->code,
            $spare->description,
            $spare->unit,
            number_format((float) $spare->quantity_on_hand, 2, '.', ''),
            number_format((float) $spare->reorder_level, 2, '.', ''),
            $spare->isLowStock() ? 'reorder' : 'ok',
            $spare->is_active ? 'active' : 'inactive',
        ]);

        return $this->csv('stock-register-'.now()->format('Ymd').'.csv', [
            'Code', 'Description', 'Unit', 'On hand', 'Reorder level', 'Stock state', 'Status',
        ], $rows);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    private function csv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, $headers, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($handle, array_map($this->safeCell(...), $row), ',', '"', '');
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCell(mixed $value): string
    {
        $cell = (string) $value;

        if ($cell !== '' && in_array($cell[0], ['=', '+', '-', '@'], true)) {
            return "'".$cell;
        }

        return $cell;
    }
}
