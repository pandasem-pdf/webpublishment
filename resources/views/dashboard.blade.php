@extends('layouts.app')

@section('eyebrow', 'Operational overview')
@section('title', 'Dashboard')
@section('subtitle')
    Training Vessel Seri Ilmu · {{ $today->format('d M Y') }} · {{ config('app.timezone') }}
@endsection

@section('actions')
    @can('create', App\Models\WorkOrder::class)
        <a class="btn btn-primary" href="{{ route('work-orders.create') }}">Open work order</a>
    @endcan
    <a class="btn btn-secondary" href="{{ route('reports.index') }}">Reports</a>
@endsection

@section('content')
    <div class="stat-grid">
        <article class="stat-card">
            <span class="stat-label">Assets</span>
            <strong>{{ $counts['assets'] }}</strong>
            <span class="stat-note">Across three or more ship systems</span>
        </article>
        <article class="stat-card stat-warn">
            <span class="stat-label">Due or overdue</span>
            <strong>{{ $counts['due'] }}</strong>
            <span class="stat-note">{{ $counts['overdue'] }} overdue · {{ $counts['incomplete'] }} incomplete</span>
        </article>
        <article class="stat-card">
            <span class="stat-label">Active work orders</span>
            <strong>{{ $counts['open_orders'] + $counts['in_progress_orders'] + $counts['submitted_orders'] }}</strong>
            <span class="stat-note">{{ $counts['submitted_orders'] }} awaiting Chief Engineer review</span>
        </article>
        <article class="stat-card stat-alert">
            <span class="stat-label">Low stock items</span>
            <strong>{{ $counts['low_stock'] }}</strong>
            <span class="stat-note">At or below reorder level</span>
        </article>
    </div>

    <div class="split-layout">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>Maintenance due schedule</h2>
                    <p class="card-note">Calendar and hours thresholds use the OR rule for dual plans. Due includes overdue.</p>
                </div>
                <div class="card-actions">
                    <a class="btn btn-ghost btn-small" href="{{ route('plans.index') }}">All plans</a>
                    <a class="btn btn-ghost btn-small" href="{{ route('reports.due') }}">CSV</a>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Plan / asset</th>
                            <th>Trigger</th>
                            <th>Threshold</th>
                            <th>State</th>
                            <th>Active order</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($planRows as $row)
                            @php($plan = $row['plan'])
                            @php($evaluation = $row['evaluation'])
                            <tr>
                                <td>
                                    <a class="strong-link" href="{{ route('plans.show', $plan) }}">{{ $plan->code }}</a>
                                    <span class="cell-note">{{ $plan->asset->code }} · {{ $plan->asset->name }}</span>
                                    <span class="cell-note">{{ $plan->task }}</span>
                                </td>
                                <td>{{ $plan->trigger_type->label() }}</td>
                                <td>
                                    @if ($evaluation->dueDate)
                                        <span class="cell-note">Date {{ $evaluation->dueDate->toDateString() }}</span>
                                    @endif
                                    @if ($evaluation->hoursDueAt !== null)
                                        <span class="cell-note">Hours {{ number_format($evaluation->hoursDueAt, 2) }} h</span>
                                    @endif
                                    @if ($evaluation->currentHours !== null)
                                        <span class="cell-note">Reading {{ number_format($evaluation->currentHours, 2) }} h</span>
                                    @endif
                                </td>
                                <td>
                                    <x-due-badge :state="$evaluation->state" />
                                    <span class="cell-note">{{ $evaluation->triggerLabel() }}</span>
                                </td>
                                <td>
                                    @if ($plan->activeWorkOrder)
                                        <a href="{{ route('work-orders.show', $plan->activeWorkOrder) }}">{{ $plan->activeWorkOrder->reference }}</a>
                                        <x-state-badge :state="$plan->activeWorkOrder->state" />
                                    @else
                                        <span class="muted">None</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No active maintenance plans.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <h2>Active work orders</h2>
                    <a class="btn btn-ghost btn-small" href="{{ route('work-orders.index') }}">View all</a>
                </div>
                <div class="card-body compact-list">
                    @forelse ($activeOrders as $order)
                        <a class="list-row" href="{{ route('work-orders.show', $order) }}">
                            <span>
                                <strong>{{ $order->reference }}</strong>
                                <small>{{ $order->plan->asset->code }} · {{ $order->plan->task }}</small>
                            </span>
                            <span class="list-end">
                                <x-state-badge :state="$order->state" />
                                <small>{{ $order->assignee?->name ?? 'Unassigned' }}</small>
                            </span>
                        </a>
                    @empty
                        <p class="empty">No active work orders.</p>
                    @endforelse
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Stock attention</h2>
                    <a class="btn btn-ghost btn-small" href="{{ route('spares.index', ['low' => 1]) }}">Low stock</a>
                </div>
                <div class="card-body compact-list">
                    @forelse ($lowStock as $spare)
                        <a class="list-row" href="{{ route('spares.show', $spare) }}">
                            <span>
                                <strong>{{ $spare->code }}</strong>
                                <small>{{ $spare->description }}</small>
                            </span>
                            <span class="list-end">
                                <strong>{{ $spare->stockLabel() }}</strong>
                                <small>Reorder at {{ number_format((float) $spare->reorder_level, 2) }}</small>
                            </span>
                        </a>
                    @empty
                        <p class="empty">No stock items at reorder level.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
