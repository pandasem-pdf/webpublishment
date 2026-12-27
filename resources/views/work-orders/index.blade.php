@extends('layouts.app')

@section('eyebrow', 'Maintenance execution')
@section('title', 'Work orders')
@section('subtitle', 'Lifecycle: Open → In progress → Submitted → Closed. Closed orders remain as permanent history.')

@section('actions')
    @can('create', App\Models\WorkOrder::class)
        <a class="btn btn-primary" href="{{ route('work-orders.create') }}">Open work order</a>
    @endcan
@endsection

@section('content')
    <section class="card">
        <form class="filter-bar" method="GET" action="{{ route('work-orders.index') }}">
            <label class="field field-inline">
                <span>Search</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Reference, plan or asset">
            </label>
            <label class="field field-inline">
                <span>State</span>
                <select name="state">
                    <option value="">All states</option>
                    @foreach ($states as $state)
                        <option value="{{ $state->value }}" @selected(request('state') === $state->value)>{{ $state->label() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="filter-actions">
                <button class="btn btn-secondary" type="submit">Filter</button>
                <a class="btn btn-ghost" href="{{ route('work-orders.index') }}">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Asset / task</th>
                        <th>State</th>
                        <th>Assignee</th>
                        <th>Completion</th>
                        <th>Updated</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a class="strong-link" href="{{ route('work-orders.show', $order) }}">{{ $order->reference }}</a></td>
                            <td>
                                <span class="cell-note">{{ $order->plan->asset->code }} · {{ $order->plan->asset->name }}</span>
                                <span>{{ $order->plan->task }}</span>
                                <span class="cell-note">Plan {{ $order->plan->code }}</span>
                            </td>
                            <td><x-state-badge :state="$order->state" /></td>
                            <td>{{ $order->assignee?->name ?? 'Unassigned' }}</td>
                            <td>
                                {{ $order->actual_completion_date?->toDateString() ?? '—' }}
                                @if ($order->actual_completion_hours !== null)
                                    <span class="cell-note">{{ number_format((float) $order->actual_completion_hours, 2) }} h</span>
                                @endif
                            </td>
                            <td>{{ $order->updated_at->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No work orders match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $orders->links('pagination.cmms') }}</div>
    </section>
@endsection
