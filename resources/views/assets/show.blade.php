@extends('layouts.app')

@section('eyebrow', 'Asset record')
@section('title')
    {{ $asset->code }} · {{ $asset->name }}
@endsection
@section('subtitle')
    {{ $asset->vessel->name }} · {{ $asset->subsystem }} · {{ $asset->location }}
@endsection

@section('actions')
    @can('update', $asset)
        <a class="btn btn-secondary" href="{{ route('assets.edit', $asset) }}">Edit asset</a>
        <a class="btn btn-primary" href="{{ route('plans.create', ['asset' => $asset->id]) }}">Add plan</a>
    @endcan
@endsection

@section('content')
    <div class="detail-grid">
        <section class="card">
            <div class="card-head"><h2>Asset details</h2></div>
            <div class="card-body">
                <dl class="meta-grid">
                    <div><dt>Asset code</dt><dd>{{ $asset->code }}</dd></div>
                    <div><dt>Vessel</dt><dd>{{ $asset->vessel->name }}</dd></div>
                    <div><dt>Subsystem</dt><dd>{{ $asset->subsystem }}</dd></div>
                    <div><dt>Location</dt><dd>{{ $asset->location }}</dd></div>
                    <div><dt>Criticality</dt><dd><span class="{{ $asset->criticality->badgeClass() }}">{{ $asset->criticality->label() }}</span></dd></div>
                    <div><dt>Service status</dt><dd><span class="{{ $asset->service_status->badgeClass() }}">{{ $asset->service_status->label() }}</span></dd></div>
                    <div><dt>Running-hour meter</dt><dd>{{ $asset->uses_running_hours ? 'Required' : 'Not used' }}</dd></div>
                    <div><dt>Current reading</dt><dd>{{ $asset->currentHours() !== null ? number_format($asset->currentHours(), 2).' h' : 'No reading recorded' }}</dd></div>
                </dl>
                @if ($asset->notes)
                    <p class="read-note">{{ $asset->notes }}</p>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Maintenance plans</h2></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Plan</th><th>Trigger</th><th>Due</th><th>Active order</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($plans as $plan)
                            <tr>
                                <td>
                                    <a class="strong-link" href="{{ route('plans.show', $plan) }}">{{ $plan->code }}</a>
                                    <span class="cell-note">{{ $plan->task }}</span>
                                </td>
                                <td>{{ $plan->trigger_type->label() }}</td>
                                <td><x-due-badge :state="$evaluations[$plan->id]->state" /></td>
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
                            <tr><td colspan="4" class="empty">No maintenance plans for this asset.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="split-layout">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>Meter readings</h2>
                    <p class="card-note">Cumulative readings in running hours. Decreases are rejected by the server.</p>
                </div>
            </div>
            <div class="card-body">
                @if ($asset->uses_running_hours)
                    @can('create', App\Models\MeterReading::class)
                        <form method="POST" action="{{ route('assets.meter-readings.store', $asset) }}" class="inline-form">
                            @csrf
                            <label class="field">
                                <span>Reading (hours)</span>
                                <input type="number" name="hours" step="0.01" min="0" value="{{ old('hours') }}" required>
                                <x-field-error name="hours" />
                            </label>
                            <label class="field">
                                <span>Recorded at</span>
                                <input type="datetime-local" name="recorded_at" value="{{ old('recorded_at', now()->format('Y-m-d\TH:i')) }}" required>
                                <x-field-error name="recorded_at" />
                            </label>
                            <label class="field">
                                <span>Note</span>
                                <input type="text" name="notes" value="{{ old('notes') }}" maxlength="255" placeholder="Optional">
                                <x-field-error name="notes" />
                            </label>
                            <button class="btn btn-primary" type="submit">Record reading</button>
                        </form>
                    @endcan
                @else
                    <p class="empty">This asset does not use a running-hour meter.</p>
                @endif

                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Recorded</th><th>Hours</th><th>By</th><th>Note</th></tr></thead>
                        <tbody>
                            @forelse ($asset->meterReadings as $reading)
                                <tr>
                                    <td>{{ $reading->recorded_at->format('d M Y H:i') }}</td>
                                    <td>{{ number_format((float) $reading->hours, 2) }} h</td>
                                    <td>{{ $reading->recordedBy?->name ?? 'System' }}</td>
                                    <td>{{ $reading->notes ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty">No meter readings recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Work-order history</h2>
                <a class="btn btn-ghost btn-small" href="{{ route('work-orders.index', ['q' => $asset->code]) }}">Filter register</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Reference</th><th>State</th><th>Assignee</th><th>Completion</th></tr></thead>
                    <tbody>
                        @forelse ($workOrders as $order)
                            <tr>
                                <td><a href="{{ route('work-orders.show', $order) }}">{{ $order->reference }}</a></td>
                                <td><x-state-badge :state="$order->state" /></td>
                                <td>{{ $order->assignee?->name ?? 'Unassigned' }}</td>
                                <td>{{ $order->actual_completion_date?->toDateString() ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">No work orders recorded for this asset.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
