@extends('layouts.app')

@section('eyebrow', 'Reporting')
@section('title', 'Reports and exports')
@section('subtitle', 'CSV exports use the same authoritative records and due calculation as the interface.')

@section('content')
    <div class="stat-grid report-grid">
        <a class="stat-card link-card" href="{{ route('reports.due') }}">
            <span class="stat-label">Maintenance due register</span>
            <strong>CSV</strong>
            <span class="stat-note">Due date, hours threshold, current reading, state and cause</span>
        </a>
        <a class="stat-card link-card" href="{{ route('reports.work-orders') }}">
            <span class="stat-label">Work-order register</span>
            <strong>CSV</strong>
            <span class="stat-note">Lifecycle, completion data, approvals and return reasons</span>
        </a>
        <a class="stat-card link-card" href="{{ route('reports.stock') }}">
            <span class="stat-label">Stock register</span>
            <strong>CSV</strong>
            <span class="stat-note">Quantities, reorder levels and stock state</span>
        </a>
    </div>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Due reconciliation</h2>
                <p class="card-note">Dashboard due counts include overdue. Each dual plan is counted once.</p>
            </div>
            <a class="btn btn-secondary btn-small" href="{{ route('reports.due') }}">Download CSV</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Plan</th><th>Asset</th><th>Trigger</th><th>Due date</th><th>Hours due</th><th>Current</th><th>State</th><th>Cause</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php($plan = $row['plan'])
                        @php($evaluation = $row['evaluation'])
                        <tr>
                            <td><a href="{{ route('plans.show', $plan) }}">{{ $plan->code }}</a></td>
                            <td>{{ $plan->asset->code }}</td>
                            <td>{{ $plan->trigger_type->label() }}</td>
                            <td>{{ $evaluation->dueDate?->toDateString() ?? '—' }}</td>
                            <td>{{ $evaluation->hoursDueAt !== null ? number_format($evaluation->hoursDueAt, 2) : '—' }}</td>
                            <td>{{ $evaluation->currentHours !== null ? number_format($evaluation->currentHours, 2) : '—' }}</td>
                            <td><x-due-badge :state="$evaluation->state" /></td>
                            <td>{{ $evaluation->triggerLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
