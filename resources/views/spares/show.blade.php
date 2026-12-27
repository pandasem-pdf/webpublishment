@extends('layouts.app')

@section('eyebrow', 'Spare item')
@section('title', $spare->code)
@section('subtitle', $spare->description)

@section('actions')
    @can('update', $spare)
        <a class="btn btn-secondary" href="{{ route('spares.edit', $spare) }}">Edit item</a>
    @endcan
@endsection

@section('content')
    <div class="detail-grid">
        <section class="card">
            <div class="card-head"><h2>Stock state</h2></div>
            <div class="card-body">
                <dl class="meta-grid">
                    <div><dt>Code</dt><dd>{{ $spare->code }}</dd></div>
                    <div><dt>Description</dt><dd>{{ $spare->description }}</dd></div>
                    <div><dt>Unit</dt><dd>{{ $spare->unit }}</dd></div>
                    <div><dt>On hand</dt><dd>{{ $spare->stockLabel() }}</dd></div>
                    <div><dt>Reorder level</dt><dd>{{ number_format((float) $spare->reorder_level, 2) }} {{ $spare->unit }}</dd></div>
                    <div><dt>Stock state</dt><dd><span class="badge {{ $spare->isLowStock() ? 'badge-overdue' : 'badge-closed' }}">{{ $spare->isLowStock() ? 'Reorder required' : 'Available' }}</span></dd></div>
                    <div><dt>Status</dt><dd><span class="badge {{ $spare->is_active ? 'badge-closed' : 'badge-incomplete' }}">{{ $spare->is_active ? 'Active' : 'Inactive' }}</span></dd></div>
                </dl>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Issue to in-progress work</h2></div>
            <div class="card-body">
                @if (auth()->user()->canMaintain() && $issueOrders->isNotEmpty())
                    <form method="POST" action="{{ route('spares.issues.store', $spare) }}" class="form-stack">
                        @csrf
                        <label class="field">
                            <span>Work order</span>
                            <select name="work_order_id" required>
                                <option value="">Select an in-progress work order</option>
                                @foreach ($issueOrders as $order)
                                    <option value="{{ $order->id }}" @selected((int) old('work_order_id') === $order->id)>
                                        {{ $order->reference }} · {{ $order->plan->asset->code }} · {{ $order->plan->task }}
                                    </option>
                                @endforeach
                            </select>
                            <x-field-error name="work_order_id" />
                        </label>
                        <label class="field">
                            <span>Quantity ({{ $spare->unit }})</span>
                            <input type="number" name="quantity" step="0.01" min="0.01" max="{{ $spare->quantity_on_hand }}" value="{{ old('quantity') }}" required>
                            <x-field-error name="quantity" />
                        </label>
                        <label class="field">
                            <span>Reason / usage note</span>
                            <input type="text" name="reason" maxlength="255" value="{{ old('reason') }}">
                            <x-field-error name="reason" />
                        </label>
                        <button class="btn btn-primary" type="submit">Issue stock</button>
                    </form>
                @elseif (auth()->user()->canMaintain())
                    <p class="empty">No in-progress work orders are available to receive this issue.</p>
                @else
                    <p class="empty">Viewer accounts can read stock but cannot issue or adjust it.</p>
                @endif
            </div>
        </section>
    </div>

    @can('adjust', $spare)
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>Stock correction</h2>
                    <p class="card-note">Corrections are separate signed movements with a mandatory reason. They never overwrite the original issue.</p>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('spares.adjustments.store', $spare) }}" class="inline-form">
                    @csrf
                    <label class="field">
                        <span>Correct quantity on hand</span>
                        <input type="number" name="quantity_on_hand" step="0.01" min="0" value="{{ old('quantity_on_hand', $spare->quantity_on_hand) }}" required>
                        <x-field-error name="quantity_on_hand" />
                    </label>
                    <label class="field field-grow">
                        <span>Reason</span>
                        <input type="text" name="reason" maxlength="255" value="{{ old('reason') }}" required placeholder="Stock count correction reference">
                        <x-field-error name="reason" />
                    </label>
                    <button class="btn btn-secondary" type="submit">Record adjustment</button>
                </form>
            </div>
        </section>
    @endcan

    <section class="card">
        <div class="card-head"><h2>Movement history</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>When</th><th>Type</th><th>Quantity</th><th>Balance after</th><th>Work order</th><th>Actor</th><th>Reason</th></tr></thead>
                <tbody>
                    @forelse ($spare->movements as $movement)
                        <tr>
                            <td>{{ $movement->occurred_at->format('d M Y H:i') }}</td>
                            <td><span class="{{ $movement->type->badgeClass() }}">{{ $movement->type->label() }}</span></td>
                            <td class="{{ (float) $movement->quantity < 0 ? 'negative' : 'positive' }}">{{ number_format((float) $movement->quantity, 2) }} {{ $spare->unit }}</td>
                            <td>{{ number_format((float) $movement->balance_after, 2) }} {{ $spare->unit }}</td>
                            <td>
                                @if ($movement->workOrder)
                                    <a href="{{ route('work-orders.show', $movement->workOrder) }}">{{ $movement->workOrder->reference }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $movement->actor?->name ?? 'System' }}</td>
                            <td>{{ $movement->reason ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">No stock movements recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
