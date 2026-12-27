<?php

namespace App\Enums;

enum WorkOrderState: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::Submitted => 'Submitted',
            self::Closed => 'Closed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'badge badge-open',
            self::InProgress => 'badge badge-progress',
            self::Submitted => 'badge badge-submitted',
            self::Closed => 'badge badge-closed',
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Closed;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $state): array => [$state->value => $state->label()])->all();
    }
}
