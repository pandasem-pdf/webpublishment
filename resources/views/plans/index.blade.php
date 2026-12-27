@extends('layouts.app')

@section('eyebrow', 'Preventive maintenance')
@section('title', 'Maintenance plans')
@section('subtitle', 'Three calendar plans, three running-hour plans and two dual-trigger plans. Dual plans are due when either threshold is reached.')

@section('actions')
    @can('create', App\Models\MaintenancePlan::class)
        <a class="btn btn-primary" href="{{ route('plans.create') }}">Add plan</a>
    @endcan
@endsection

@section('content')
    <section class="card">
        <form class="filter-bar" method="GET" action="{{ route('plans.index') }}">
            <label class="field field-inline">
                <span>Search</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Plan, task or asset">
            </label>
            <label class="field field-inline">
                <span>Trigger</span>
                <select name="trigger">
                    <option value="">All triggers</option>
                    @foreach ($triggers as $trigger)
                        <option value="{{ $trigger->value }}" @selected(request('trigger') === $trigger->value)>{{ $trigger->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field field-inline">
                <span>Due state</span>
                <select name="due">
                    <option value="">Any state</option>
                    @foreach (App\Enums\DueState::cases() as $state)
                        <option value="{{ $state->value }}" @selected(request('due') === $state->value)>{{ $state->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field field-inline">
                <span>Active</span>
                <select name="active">
                    <option value="">All plans</option>
                    <option value="1" @selected(request('active') === '1')>Active only</option>
                    <option value="0" @selected(request('active') === '0')>Inactive only</option>
                </select>
            </label>
            <div class="filter-actions">
                <button class="btn btn-secondary" type="submit">Filter</button>
                <a class="btn btn-ghost" href="{{ route('plans.index') }}">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Plan / asset</th>
                        <th>Trigger</th>
                        <th>Baseline</th>
                        <th>Due threshold</th>
                        <th>State</th>
                        <th>Active order</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php($plan = $row['plan'])
                        @php($evaluation = $row['evaluation'])
                        <tr>
                            <td>
                                <a class="strong-link" href="{{ route('plans.show', $plan) }}">{{ $plan->code }}</a>
                                <span class="cell-note">{{ $plan->asset->code }} · {{ $plan->asset->name }}</span>
                                <span class="cell-note">{{ $plan->task }}</span>
                                @unless ($plan->is_active)
                                    <span class="badge badge-incomplete">Inactive</span>
                                @endunless
                            </td>
                            <td>{{ $plan->trigger_type->label() }}</td>
                            <td>
                                @if ($evaluation->dueDate)
                                    <span class="cell-note">Date {{ $plan->last_completion_date?->toDateString() }}</span>
                                @endif
                                @if ($plan->last_completion_hours !== null)
                                    <span class="cell-note">Hours {{ number_format((float) $plan->last_completion_hours, 2) }} h</span>
                                @endif
                            </td>
                            <td>
                                @if ($evaluation->dueDate)
                                    <span class="cell-note">Date {{ $evaluation->dueDate->toDateString() }}</span>
                                @endif
                                @if ($evaluation->hoursDueAt !== null)
                                    <span class="cell-note">Hours {{ number_format($evaluation->hoursDueAt, 2) }} h</span>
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
                        <tr><td colspan="6" class="empty">No maintenance plans match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
