@extends('layouts.app')

@section('eyebrow', 'New work order')
@section('title', 'Open a work order')
@section('subtitle', 'Only plans without an active order are listed. The database also prevents duplicate active orders for one plan.')

@section('content')
    <form class="card form-card" method="POST" action="{{ route('work-orders.store') }}">
        @csrf
        <div class="card-body form-stack">
            @if ($plans->isEmpty())
                <div class="alert alert-warning">
                    Every active plan already has an active work order. Close an existing order before opening another.
                </div>
            @else
                <label class="field">
                    <span>Maintenance plan</span>
                    <select name="plan_id" required>
                        <option value="">Select a plan</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected((int) old('plan_id', $selectedPlan) === $plan->id)>
                                {{ $plan->code }} · {{ $plan->asset->code }} {{ $plan->asset->name }} · {{ $plan->trigger_type->label() }} · {{ $plan->task }}
                            </option>
                        @endforeach
                    </select>
                    <x-field-error name="plan_id" />
                </label>

                <label class="field">
                    <span>Assign to Technician (optional)</span>
                    <select name="assigned_to">
                        <option value="">Unassigned</option>
                        @foreach ($technicians as $technician)
                            <option value="{{ $technician->id }}" @selected((int) old('assigned_to') === $technician->id)>{{ $technician->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="assigned_to" />
                </label>

                <div class="notice">
                    <strong>Baseline rule</strong>
                    <p>Opening or submitting work does not move the plan baseline. Only Chief Engineer closure advances the baseline using the actual completion date and hours.</p>
                </div>

                <div class="form-actions">
                    <a class="btn btn-ghost" href="{{ route('work-orders.index') }}">Cancel</a>
                    <button class="btn btn-primary" type="submit" @disabled($plans->isEmpty())>Open work order</button>
                </div>
            @endif
        </div>
    </form>
@endsection
