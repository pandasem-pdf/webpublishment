@extends('layouts.app')

@section('eyebrow', $plan->exists ? 'Edit maintenance plan' : 'New maintenance plan')
@section('title', $plan->exists ? 'Edit '.$plan->code : 'Add maintenance plan')
@section('subtitle', 'Active calendar and hours plans require a verified baseline. Missing data must never be replaced by zero.')

@section('content')
    <form class="card form-card" method="POST" action="{{ $plan->exists ? route('plans.update', $plan) : route('plans.store') }}" id="plan-form">
        @csrf
        @if ($plan->exists)
            @method('PUT')
        @endif

        <div class="card-body form-stack">
            <div class="form-grid">
                <label class="field">
                    <span>Asset</span>
                    <select name="asset_id" required>
                        @foreach ($assets as $asset)
                            <option value="{{ $asset->id }}" @selected((int) old('asset_id', $plan->asset_id) === $asset->id)>
                                {{ $asset->code }} · {{ $asset->name }} ({{ $asset->uses_running_hours ? 'metered' : 'calendar only' }})
                            </option>
                        @endforeach
                    </select>
                    <x-field-error name="asset_id" />
                </label>

                <label class="field">
                    <span>Plan code</span>
                    <input type="text" name="code" value="{{ old('code', $plan->code) }}" maxlength="32" pattern="[A-Z0-9-]+" required placeholder="CAL-04">
                    <x-field-error name="code" />
                </label>

                <label class="field field-span">
                    <span>Maintenance task</span>
                    <input type="text" name="task" value="{{ old('task', $plan->task) }}" maxlength="255" required placeholder="Inspect and renew fire pump packing">
                    <x-field-error name="task" />
                </label>

                <label class="field">
                    <span>Trigger basis</span>
                    <select name="trigger_type" id="trigger-type" required>
                        @foreach ($triggers as $trigger)
                            <option value="{{ $trigger->value }}" @selected(old('trigger_type', $plan->trigger_type?->value) === $trigger->value)>{{ $trigger->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="trigger_type" />
                </label>

                <label class="field" data-trigger="calendar dual">
                    <span>Calendar interval (days)</span>
                    <input type="number" name="interval_days" min="1" max="3650" value="{{ old('interval_days', $plan->interval_days) }}">
                    <x-field-error name="interval_days" />
                </label>

                <label class="field" data-trigger="hours dual">
                    <span>Running-hours interval</span>
                    <input type="number" name="interval_hours" min="0.01" step="0.01" max="1000000" value="{{ old('interval_hours', $plan->interval_hours) }}">
                    <x-field-error name="interval_hours" />
                </label>

                @if ($plan->exists)
                    <div class="field field-span">
                        <span>Verified baselines (read-only)</span>
                        <div class="baseline-readonly">
                            <span>Date: <strong>{{ $plan->last_completion_date?->toDateString() ?? 'Missing' }}</strong></span>
                            <span>Hours: <strong>{{ $plan->last_completion_hours !== null ? number_format((float) $plan->last_completion_hours, 2).' h' : 'Missing' }}</strong></span>
                        </div>
                        <p class="field-hint">Baselines move only when the Chief Engineer closes a work order using actual completion data.</p>
                    </div>
                @else
                    <label class="field" data-trigger="calendar dual">
                        <span>Last verified completion date</span>
                        <input type="date" name="last_completion_date" value="{{ old('last_completion_date', $plan->last_completion_date?->toDateString()) }}" max="{{ now()->toDateString() }}">
                        <x-field-error name="last_completion_date" />
                    </label>

                    <label class="field" data-trigger="hours dual">
                        <span>Last verified completion hours</span>
                        <input type="number" name="last_completion_hours" min="0" step="0.01" max="10000000" value="{{ old('last_completion_hours', $plan->last_completion_hours) }}">
                        <x-field-error name="last_completion_hours" />
                    </label>
                @endif

                <label class="field">
                    <span>Source label</span>
                    <input type="text" name="source_label" value="{{ old('source_label', $plan->source_label ?? 'Synthetic teaching scenario') }}" maxlength="255">
                    <x-field-error name="source_label" />
                </label>

                <label class="check-row field-span">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $plan->is_active ?? true) === '1')>
                    <span>Active plan (eligible for due evaluation and new work orders)</span>
                </label>

                <label class="field field-span">
                    <span>Notes / boundary assumptions</span>
                    <textarea name="notes" rows="4" maxlength="2000">{{ old('notes', $plan->notes) }}</textarea>
                    <x-field-error name="notes" />
                </label>
            </div>

            <div class="notice">
                <strong>Teaching rule</strong>
                <p>Calendar due date = last completion date + interval days. Hours threshold = last completion hours + interval hours. A dual plan is due when either threshold is reached, not both.</p>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost" href="{{ $plan->exists ? route('plans.show', $plan) : route('plans.index') }}">Cancel</a>
                <button class="btn btn-primary" type="submit">{{ $plan->exists ? 'Save plan' : 'Create plan' }}</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const trigger = document.getElementById('trigger-type');
            const fields = document.querySelectorAll('[data-trigger]');
            const update = () => {
                fields.forEach((field) => {
                    field.hidden = !field.dataset.trigger.split(' ').includes(trigger.value);
                });
            };
            trigger.addEventListener('change', update);
            update();
        })();
    </script>
@endpush
