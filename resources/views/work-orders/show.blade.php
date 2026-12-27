@extends('layouts.app')

@section('eyebrow', 'Work order')
@section('title', $order->reference)
@section('subtitle')
    {{ $order->plan->asset->code }} · {{ $order->plan->asset->name }} · {{ $order->plan->task }}
@endsection

@section('actions')
    <x-state-badge :state="$order->state" />
    <a class="btn btn-ghost" href="{{ route('plans.show', $order->plan) }}">View plan</a>
@endsection

@section('content')
    <section class="card">
        <div class="workflow-track" aria-label="Work-order lifecycle">
            @foreach (App\Enums\WorkOrderState::cases() as $step)
                <div @class(['workflow-step', 'done' => $order->state === $step, 'past' => $order->state->value !== 'open' && array_search($step->value, ['open', 'in_progress', 'submitted', 'closed'], true) < array_search($order->state->value, ['open', 'in_progress', 'submitted', 'closed'], true)])>
                    <span class="workflow-dot"></span>
                    <strong>{{ $step->label() }}</strong>
                </div>
            @endforeach
        </div>
    </section>

    <div class="detail-grid">
        <section class="card">
            <div class="card-head"><h2>Order details</h2></div>
            <div class="card-body">
                <dl class="meta-grid">
                    <div><dt>Reference</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>State</dt><dd><x-state-badge :state="$order->state" /></dd></div>
                    <div><dt>Plan</dt><dd><a href="{{ route('plans.show', $order->plan) }}">{{ $order->plan->code }}</a></dd></div>
                    <div><dt>Asset</dt><dd><a href="{{ route('assets.show', $order->plan->asset) }}">{{ $order->plan->asset->code }} · {{ $order->plan->asset->name }}</a></dd></div>
                    <div><dt>Assignee</dt><dd>{{ $order->assignee?->name ?? 'Unassigned' }}</dd></div>
                    <div><dt>Created by</dt><dd>{{ $order->creator?->name ?? 'System' }}</dd></div>
                    <div><dt>Started</dt><dd>{{ $order->started_at?->format('d M Y H:i') ?? '—' }} {{ $order->starter ? '· '.$order->starter->name : '' }}</dd></div>
                    <div><dt>Submitted</dt><dd>{{ $order->submitted_at?->format('d M Y H:i') ?? '—' }} {{ $order->submitter ? '· '.$order->submitter->name : '' }}</dd></div>
                    <div><dt>Actual completion</dt><dd>{{ $order->actual_completion_date?->toDateString() ?? '—' }} @if ($order->actual_completion_hours !== null) · {{ number_format((float) $order->actual_completion_hours, 2) }} h @endif</dd></div>
                    <div><dt>Approved / closed</dt><dd>{{ $order->approved_at?->format('d M Y H:i') ?? '—' }}</dd></div>
                </dl>
                @if ($order->completion_evidence)
                    <div class="read-note">
                        <strong>Completion evidence</strong>
                        <p>{{ $order->completion_evidence }}</p>
                    </div>
                @endif
                @if ($order->return_reason)
                    <div class="alert alert-warning">
                        <strong>Latest return reason</strong>
                        <p>{{ $order->return_reason }}</p>
                    </div>
                @endif
                @if ($order->closure_notes)
                    <div class="read-note">
                        <strong>Closure notes</strong>
                        <p>{{ $order->closure_notes }}</p>
                    </div>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Plan due state</h2></div>
            <div class="card-body">
                <x-due-summary :plan="$order->plan" :evaluation="$evaluation" />
                @if ($evaluation->warnings)
                    <div class="alert alert-warning">
                        <ul>
                            @foreach ($evaluation->warnings as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card-head"><h2>Action panel</h2></div>
        <div class="card-body action-grid">
            @can('assign', $order)
                @if ($order->isActive())
                    <form method="POST" action="{{ route('work-orders.assign', $order) }}" class="action-card">
                        @csrf
                        <h3>Assign Technician</h3>
                        <label class="field">
                            <span>Technician</span>
                            <select name="assigned_to">
                                <option value="">Unassigned</option>
                                @foreach ($technicians as $technician)
                                    <option value="{{ $technician->id }}" @selected($order->assigned_to === $technician->id)>{{ $technician->name }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="assigned_to" />
                        </label>
                        <button class="btn btn-secondary" type="submit">Update assignment</button>
                    </form>
                @endif
            @endcan

            @if ($order->state === App\Enums\WorkOrderState::Open)
                @can('start', $order)
                    <form method="POST" action="{{ route('work-orders.start', $order) }}" class="action-card">
                        @csrf
                        <h3>Start work</h3>
                        <p class="muted">Records who started the task and when. The plan baseline does not move.</p>
                        <button class="btn btn-primary" type="submit">Start work order</button>
                    </form>
                @endcan
            @endif

            @if ($order->state === App\Enums\WorkOrderState::InProgress)
                @can('submit', $order)
                    <form method="POST" action="{{ route('work-orders.submit', $order) }}" class="action-card">
                        @csrf
                        <h3>Submit completion</h3>
                        <label class="field">
                            <span>Actual completion date</span>
                            <input type="date" name="actual_completion_date" value="{{ old('actual_completion_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                            <x-field-error name="actual_completion_date" />
                        </label>
                        <label class="field">
                            <span>Actual completion hours @if ($order->plan->trigger_type->requiresHours()) (required) @endif</span>
                            <input type="number" name="actual_completion_hours" step="0.01" min="0" value="{{ old('actual_completion_hours', $order->plan->asset->currentHours()) }}">
                            <x-field-error name="actual_completion_hours" />
                        </label>
                        <label class="field">
                            <span>Completion evidence</span>
                            <textarea name="completion_evidence" rows="4" maxlength="5000" required placeholder="Describe work performed, readings checked and synthetic evidence reference.">{{ old('completion_evidence') }}</textarea>
                            <x-field-error name="completion_evidence" />
                        </label>
                        <button class="btn btn-primary" type="submit">Submit for review</button>
                    </form>
                @endcan
            @endif

            @if ($order->state === App\Enums\WorkOrderState::Submitted)
                @can('returnToProgress', $order)
                    <form method="POST" action="{{ route('work-orders.return', $order) }}" class="action-card">
                        @csrf
                        <h3>Return to Technician</h3>
                        <label class="field">
                            <span>Return reason (required)</span>
                            <textarea name="return_reason" rows="3" maxlength="2000" required>{{ old('return_reason') }}</textarea>
                            <x-field-error name="return_reason" />
                        </label>
                        <button class="btn btn-secondary" type="submit">Return work order</button>
                    </form>
                @endcan

                @can('close', $order)
                    <form method="POST" action="{{ route('work-orders.close', $order) }}" class="action-card action-card-primary">
                        @csrf
                        <h3>Approve and close</h3>
                        <p class="muted">This advances the plan baseline in one transaction using {{ $order->actual_completion_date?->toDateString() }} @if ($order->actual_completion_hours !== null) and {{ number_format((float) $order->actual_completion_hours, 2) }} h @endif.</p>
                        <label class="field">
                            <span>Closure notes</span>
                            <textarea name="closure_notes" rows="3" maxlength="2000">{{ old('closure_notes') }}</textarea>
                            <x-field-error name="closure_notes" />
                        </label>
                        <button class="btn btn-primary" type="submit">Close work order</button>
                    </form>
                @endcan
            @endif

            @if (! $order->isActive())
                <div class="action-card">
                    <h3>Closed history</h3>
                    <p class="muted">This order is retained permanently. A repeated close request is rejected and cannot advance the baseline again.</p>
                </div>
            @endif

            @if ($issueOrders->isNotEmpty())
                <div class="action-card">
                    <h3>Spare parts</h3>
                    <p class="muted">Issue stock from a spare item page and link it to an in-progress work order such as this one.</p>
                    <a class="btn btn-secondary" href="{{ route('spares.index') }}">Open spares register</a>
                </div>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Submission history</h2>
                <p class="card-note">A returned submission is preserved; resubmission creates a new record.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Submitted</th><th>By</th><th>Actual date</th><th>Actual hours</th><th>Outcome</th><th>Reason</th></tr>
                </thead>
                <tbody>
                    @forelse ($order->submissions as $submission)
                        <tr>
                            <td>{{ $submission->submitted_at->format('d M Y H:i') }}</td>
                            <td>{{ $submission->submitter?->name ?? '—' }}</td>
                            <td>{{ $submission->actual_completion_date->toDateString() }}</td>
                            <td>{{ $submission->actual_completion_hours !== null ? number_format((float) $submission->actual_completion_hours, 2).' h' : '—' }}</td>
                            <td>
                                @if ($submission->approved_at)
                                    <span class="badge badge-closed">Approved</span>
                                @elseif ($submission->returned_at)
                                    <span class="badge badge-due">Returned</span>
                                @else
                                    <span class="badge badge-submitted">Awaiting review</span>
                                @endif
                            </td>
                            <td>{{ $submission->return_reason ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No submission record yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
