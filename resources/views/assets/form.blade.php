@extends('layouts.app')

@section('eyebrow', $asset->exists ? 'Edit asset' : 'New asset')
@section('title', $asset->exists ? 'Edit '.$asset->code : 'Add asset')
@section('subtitle', 'Asset identifiers and service status are preserved for historical records.')

@section('content')
    <form class="card form-card" method="POST" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}">
        @csrf
        @if ($asset->exists)
            @method('PUT')
        @endif

        <div class="card-body form-stack">
            <div class="form-grid">
                <label class="field">
                    <span>Vessel</span>
                    <select name="vessel_id" required>
                        @foreach ($vessels as $vessel)
                            <option value="{{ $vessel->id }}" @selected((int) old('vessel_id', $asset->vessel_id) === $vessel->id)>{{ $vessel->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="vessel_id" />
                </label>

                <label class="field">
                    <span>Asset code</span>
                    <input type="text" name="code" value="{{ old('code', $asset->code) }}" maxlength="32" pattern="[A-Z0-9-]+" required placeholder="A11">
                    <x-field-error name="code" />
                </label>

                <label class="field">
                    <span>Asset name</span>
                    <input type="text" name="name" value="{{ old('name', $asset->name) }}" maxlength="255" required>
                    <x-field-error name="name" />
                </label>

                <label class="field">
                    <span>Subsystem</span>
                    <input type="text" name="subsystem" value="{{ old('subsystem', $asset->subsystem) }}" maxlength="96" required placeholder="Propulsion">
                    <x-field-error name="subsystem" />
                </label>

                <label class="field">
                    <span>Location</span>
                    <input type="text" name="location" value="{{ old('location', $asset->location) }}" maxlength="128" required placeholder="Engine room">
                    <x-field-error name="location" />
                </label>

                <label class="field">
                    <span>Criticality</span>
                    <select name="criticality" required>
                        @foreach ($criticalities as $criticality)
                            <option value="{{ $criticality->value }}" @selected(old('criticality', $asset->criticality?->value) === $criticality->value)>{{ $criticality->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="criticality" />
                </label>

                <label class="field">
                    <span>Service status</span>
                    <select name="service_status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('service_status', $asset->service_status?->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="service_status" />
                </label>

                <label class="check-row field-span">
                    <input type="hidden" name="uses_running_hours" value="0">
                    <input type="checkbox" name="uses_running_hours" value="1" @checked((string) old('uses_running_hours', $asset->uses_running_hours) === '1')>
                    <span>This asset uses a cumulative running-hour meter</span>
                </label>

                <label class="field field-span">
                    <span>Notes</span>
                    <textarea name="notes" rows="4" maxlength="2000">{{ old('notes', $asset->notes) }}</textarea>
                    <x-field-error name="notes" />
                </label>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost" href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}">Cancel</a>
                <button class="btn btn-primary" type="submit">{{ $asset->exists ? 'Save asset' : 'Create asset' }}</button>
            </div>
        </div>
    </form>
@endsection
