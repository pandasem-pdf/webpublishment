@extends('layouts.app')

@section('eyebrow', $spare->exists ? 'Edit spare item' : 'New spare item')
@section('title', $spare->exists ? 'Edit '.$spare->code : 'Add spare item')
@section('subtitle', 'Use a clear stock unit and a reorder level that can trigger a shortage warning.')

@section('content')
    <form class="card form-card" method="POST" action="{{ $spare->exists ? route('spares.update', $spare) : route('spares.store') }}">
        @csrf
        @if ($spare->exists)
            @method('PUT')
        @endif

        <div class="card-body form-stack">
            <div class="form-grid">
                <label class="field">
                    <span>Item code</span>
                    <input type="text" name="code" value="{{ old('code', $spare->code) }}" maxlength="32" pattern="[A-Z0-9-]+" required placeholder="SP-007">
                    <x-field-error name="code" />
                </label>

                <label class="field field-span">
                    <span>Description</span>
                    <input type="text" name="description" value="{{ old('description', $spare->description) }}" maxlength="255" required>
                    <x-field-error name="description" />
                </label>

                <label class="field">
                    <span>Stock unit</span>
                    <input type="text" name="unit" value="{{ old('unit', $spare->unit) }}" maxlength="24" required placeholder="pcs, litre, kit">
                    <x-field-error name="unit" />
                </label>

                @if (! $spare->exists)
                    <label class="field">
                        <span>Opening quantity on hand</span>
                        <input type="number" name="quantity_on_hand" step="0.01" min="0" value="{{ old('quantity_on_hand', 0) }}" required>
                        <p class="field-hint">Recorded as a signed opening-balance movement.</p>
                        <x-field-error name="quantity_on_hand" />
                    </label>
                @else
                    <div class="field">
                        <span>Quantity on hand</span>
                        <p class="readonly-value">{{ $spare->stockLabel() }}</p>
                        <p class="field-hint">Stock changes use issue or correction movements only. Edit this item to change its code, description, unit or reorder level.</p>
                    </div>
                @endif

                <label class="field">
                    <span>Reorder level</span>
                    <input type="number" name="reorder_level" step="0.01" min="0" value="{{ old('reorder_level', $spare->reorder_level ?? 0) }}" required>
                    <x-field-error name="reorder_level" />
                </label>

                <label class="check-row field-span">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $spare->is_active ?? true) === '1')>
                    <span>Active spare item</span>
                </label>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost" href="{{ $spare->exists ? route('spares.show', $spare) : route('spares.index') }}">Cancel</a>
                <button class="btn btn-primary" type="submit">{{ $spare->exists ? 'Save item' : 'Create item' }}</button>
            </div>
        </div>
    </form>
@endsection
