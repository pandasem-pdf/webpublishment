@props(['plan', 'evaluation'])

<div class="due-summary">
    <div>
        <span class="meta-label">Calendar threshold</span>
        <strong>{{ $plan->last_completion_date?->toDateString() ?? 'Missing' }}
            @if ($plan->interval_days)
                + {{ $plan->interval_days }} d
            @endif
        </strong>
        <span class="meta-note">{{ $evaluation->dueDate?->toDateString() ?? 'No due date' }}</span>
    </div>
    <div>
        <span class="meta-label">Running-hours threshold</span>
        <strong>
            @if ($plan->last_completion_hours !== null)
                {{ number_format((float) $plan->last_completion_hours, 2) }} h
                @if ($plan->interval_hours)
                    + {{ number_format((float) $plan->interval_hours, 2) }} h
                @endif
            @else
                Missing
            @endif
        </strong>
        <span class="meta-note">{{ $evaluation->hoursDueAt !== null ? number_format($evaluation->hoursDueAt, 2).' h' : 'No hours threshold' }}</span>
    </div>
    <div>
        <span class="meta-label">Current reading</span>
        <strong>{{ $evaluation->currentHours !== null ? number_format($evaluation->currentHours, 2).' h' : 'Missing' }}</strong>
        <span class="meta-note">{{ $evaluation->triggerLabel() }}</span>
    </div>
    <div>
        <span class="meta-label">Result</span>
        <x-due-badge :state="$evaluation->state" />
        @foreach ($evaluation->warnings as $warning)
            <span class="meta-note warn">{{ $warning }}</span>
        @endforeach
    </div>
</div>
