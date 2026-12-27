@extends('layouts.app')

@section('eyebrow', 'Chief Engineer only')
@section('title', 'Audit trail')
@section('subtitle', 'Attributable actions with actor, time, record reference, reason and redacted change data. Passwords and tokens are never stored here.')

@section('content')
    <section class="card">
        <form class="filter-bar" method="GET" action="{{ route('audit.index') }}">
            <label class="field field-inline">
                <span>Action contains</span>
                <input type="search" name="action" value="{{ request('action') }}" placeholder="work_order.closed">
            </label>
            <div class="filter-actions">
                <button class="btn btn-secondary" type="submit">Filter</button>
                <a class="btn btn-ghost" href="{{ route('audit.index') }}">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Record</th><th>Reason</th><th>Change summary</th></tr></thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td>{{ $event->created_at?->format('d M Y H:i:s') }}</td>
                            <td>{{ $event->actor?->name ?? 'System' }}</td>
                            <td><code>{{ $event->action }}</code></td>
                            <td>
                                {{ class_basename($event->auditable_type) }}
                                @if ($event->auditable_id)
                                    #{{ $event->auditable_id }}
                                @endif
                                <span class="cell-note">{{ $event->ip_address }}</span>
                            </td>
                            <td>{{ $event->reason ?? '—' }}</td>
                            <td>
                                @if ($event->changes)
                                    <details>
                                        <summary>{{ count($event->changes) }} field{{ count($event->changes) === 1 ? '' : 's' }}</summary>
                                        <pre class="json">{{ json_encode($event->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No audit events recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $events->links('pagination.cmms') }}</div>
    </section>
@endsection
