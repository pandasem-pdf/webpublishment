@extends('layouts.app')

@section('eyebrow', 'Maintenance plan')
@section('title', $plan->code)
@section('subtitle')
    {{ $plan->task }} · {{ $plan->asset->code }} {{ $plan->asset->name }}
@endsection

@section('actions')
    @if ($plan->is_active && ! $plan->activeWorkOrder)
        @can('create', App\Models\WorkOrder::class)
            <a class="btn btn-primary" href="{{ route('work-orders.create', ['plan' => $plan->id]) }}">Open work order</a>
        @endcan
    @endif
    @can('update', $plan)
        <a class="btn btn-secondary" href="{{ route('plans.edit', $plan) }}">Edit plan</a>
    @endcan
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Due evaluation</h2>
                <p class="card-note">Evaluated against the latest meter reading and the project date in {{ config('app.timezone') }}.</p>
            </div>
            <x-due-badge :state="$evaluation->state" />
        </div>
        <div class="card-body">
            <x-due-summary :plan="$plan" :evaluation="$evaluation" />

            @if ($evaluation->warnings)
                <div class="alert alert-warning">
                    <strong>Incomplete check</strong>
                    <ul>
                        @foreach ($evaluation->warnings as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    <div class="detail-grid">
        <section class="card">
            <div class="card-head"><h2>Plan definition</h2></div>
            <div class="card-body">
                <dl class="meta-grid">
                    <div><dt>Plan code</dt><dd>{{ $plan->code }}</dd></div>
                    <div><dt>Asset</dt><dd><a href="{{ route('assets.show', $plan->asset) }}">{{ $plan->asset->code }} · {{ $plan->asset->name }}</a></dd></div>
                    <div><dt>Trigger basis</dt><dd>{{ $plan->trigger_type->label() }}</dd></div>
                    <div><dt>Calendar interval</dt><dd>{{ $plan->interval_days ? $plan->interval_days.' days' : 'Not applicable' }}</dd></div>
                    <div><dt>Hours interval</dt><dd>{{ $plan->interval_hours !== null ? number_format((float) $plan->interval_hours, 2).' h' : 'Not applicable' }}</dd></div>
                    <div><dt>Baseline date</dt><dd>{{ $plan->last_completion_date?->toDateString() ?? 'Missing' }}</dd></div>
                    <div><dt>Baseline hours</dt><dd>{{ $plan->last_completion_hours !== null ? number_format((float) $plan->last_completion_hours, 2).' h' : 'Missing' }}</dd></div>
                    <div><dt>Source label</dt><dd>{{ $plan->source_label }}</dd></div>
                    <div><dt>Status</dt><dd><span class="badge {{ $plan->is_active ? 'badge-closed' : 'badge-incomplete' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span></dd></div>
                    <div><dt>Created by</dt><dd>{{ $plan->createdBy?->name ?? 'System' }}</dd></div>
                </dl>
                @if ($plan->notes)
                    <p class="read-note">{{ $plan->notes }}</p>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Work-order history</h2>
                @if ($plan->activeWorkOrder)
                    <a class="btn btn-secondary btn-small" href="{{ route('work-orders.show', $plan->activeWorkOrder) }}">Open active order</a>
                @endif
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Reference</th><th>State</th><th>Assignee</th><th>Completion</th></tr></thead>
                    <tbody>
                        @forelse ($plan->workOrders as $order)
                            <tr>
                                <td><a href="{{ route('work-orders.show', $order) }}">{{ $order->reference }}</a></td>
                                <td><x-state-badge :state="$order->state" /></td>
                                <td>{{ $order->assignee?->name ?? 'Unassigned' }}</td>
                                <td>
                                    {{ $order->actual_completion_date?->toDateString() ?? '—' }}
                                    @if ($order->actual_completion_hours !== null)
                                        <span class="cell-note">{{ number_format((float) $order->actual_completion_hours, 2) }} h</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">No work orders yet for this plan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
