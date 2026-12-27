@extends('layouts.app')

@section('eyebrow', 'Stores and spares')
@section('title', 'Spare items')
@section('subtitle', 'Stock issues are linked to work orders and recorded as traceable signed movements.')

@section('actions')
    @can('create', App\Models\SpareItem::class)
        <a class="btn btn-primary" href="{{ route('spares.create') }}">Add spare item</a>
    @endcan
@endsection

@section('content')
    <section class="card">
        <form class="filter-bar" method="GET" action="{{ route('spares.index') }}">
            <label class="field field-inline">
                <span>Search</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Code or description">
            </label>
            <label class="check-row field-inline">
                <input type="checkbox" name="low" value="1" @checked(request()->boolean('low'))>
                <span>Only at or below reorder level</span>
            </label>
            <div class="filter-actions">
                <button class="btn btn-secondary" type="submit">Filter</button>
                <a class="btn btn-ghost" href="{{ route('spares.index') }}">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Code</th><th>Description</th><th>On hand</th><th>Reorder level</th><th>Stock state</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($spares as $spare)
                        <tr>
                            <td><a class="strong-link" href="{{ route('spares.show', $spare) }}">{{ $spare->code }}</a></td>
                            <td>{{ $spare->description }}</td>
                            <td>{{ $spare->stockLabel() }}</td>
                            <td>{{ number_format((float) $spare->reorder_level, 2) }} {{ $spare->unit }}</td>
                            <td>
                                <span class="badge {{ $spare->isLowStock() ? 'badge-overdue' : 'badge-closed' }}">
                                    {{ $spare->isLowStock() ? 'Reorder' : 'Available' }}
                                </span>
                            </td>
                            <td><span class="badge {{ $spare->is_active ? 'badge-closed' : 'badge-incomplete' }}">{{ $spare->is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No spare items match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $spares->links('pagination.cmms') }}</div>
    </section>
@endsection
