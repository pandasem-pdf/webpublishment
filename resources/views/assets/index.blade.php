@extends('layouts.app')

@section('eyebrow', 'Ship equipment register')
@section('title', 'Assets')
@section('subtitle', 'Ten synthetic assets across propulsion, electrical, bilge, fire, steering, cooling and compressed-air systems.')

@section('actions')
    @can('create', App\Models\Asset::class)
        <a class="btn btn-primary" href="{{ route('assets.create') }}">Add asset</a>
    @endcan
@endsection

@section('content')
    <section class="card">
        <form class="filter-bar" method="GET" action="{{ route('assets.index') }}">
            <label class="field field-inline">
                <span>Search</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Code, name or subsystem">
            </label>
            <label class="field field-inline">
                <span>Subsystem</span>
                <select name="subsystem">
                    <option value="">All subsystems</option>
                    @foreach ($subsystems as $subsystem)
                        <option value="{{ $subsystem }}" @selected(request('subsystem') === $subsystem)>{{ $subsystem }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field field-inline">
                <span>Criticality</span>
                <select name="criticality">
                    <option value="">All levels</option>
                    @foreach ($criticalities as $criticality)
                        <option value="{{ $criticality->value }}" @selected(request('criticality') === $criticality->value)>{{ $criticality->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field field-inline">
                <span>Service</span>
                <select name="status">
                    <option value="">All</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="filter-actions">
                <button class="btn btn-secondary" type="submit">Filter</button>
                <a class="btn btn-ghost" href="{{ route('assets.index') }}">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Subsystem</th>
                        <th>Location</th>
                        <th>Criticality</th>
                        <th>Service</th>
                        <th>Hours</th>
                        <th>Plans</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assets as $asset)
                        <tr>
                            <td>
                                <a class="strong-link" href="{{ route('assets.show', $asset) }}">{{ $asset->code }}</a>
                                <span class="cell-note">{{ $asset->name }}</span>
                            </td>
                            <td>{{ $asset->subsystem }}</td>
                            <td>{{ $asset->location }}</td>
                            <td><span class="{{ $asset->criticality->badgeClass() }}">{{ $asset->criticality->label() }}</span></td>
                            <td><span class="{{ $asset->service_status->badgeClass() }}">{{ $asset->service_status->label() }}</span></td>
                            <td>
                                @if ($asset->uses_running_hours)
                                    {{ $asset->currentHours() !== null ? number_format($asset->currentHours(), 2).' h' : 'No reading' }}
                                @else
                                    <span class="muted">Not metered</span>
                                @endif
                            </td>
                            <td>{{ $asset->maintenance_plans_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">No assets match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $assets->links('pagination.cmms') }}</div>
    </section>
@endsection
