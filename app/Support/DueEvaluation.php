<?php

namespace App\Support;

use App\Enums\DueState;
use Carbon\CarbonImmutable;

final readonly class DueEvaluation
{
    /**
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public DueState $state,
        public ?CarbonImmutable $dueDate = null,
        public ?float $hoursDueAt = null,
        public ?DueState $calendarState = null,
        public ?DueState $hoursState = null,
        public ?float $currentHours = null,
        public ?int $daysUntilDue = null,
        public ?float $hoursUntilDue = null,
        public ?string $triggerCause = null,
        public array $warnings = [],
    ) {}

    public function needsAttention(): bool
    {
        return $this->state->needsAttention();
    }

    public function isIncomplete(): bool
    {
        return $this->state === DueState::Incomplete;
    }

    public function triggerLabel(): string
    {
        return match ($this->triggerCause) {
            'calendar' => 'Calendar threshold',
            'hours' => 'Running-hours threshold',
            'both' => 'Both thresholds',
            'calendar_incomplete', 'hours_incomplete' => 'Incomplete check',
            default => '—',
        };
    }

    /**
     * @return array<int, string>
     */
    public function warningMessages(): array
    {
        return $this->warnings;
    }
}
