<?php

namespace App\Enums;

enum DueState: string
{
    case NotDue = 'not_due';
    case Due = 'due';
    case Overdue = 'overdue';
    case Incomplete = 'incomplete';

    public function label(): string
    {
        return match ($this) {
            self::NotDue => 'Not due',
            self::Due => 'Due',
            self::Overdue => 'Overdue',
            self::Incomplete => 'Incomplete',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NotDue => 'badge badge-notdue',
            self::Due => 'badge badge-due',
            self::Overdue => 'badge badge-overdue',
            self::Incomplete => 'badge badge-incomplete',
        };
    }

    public function needsAttention(): bool
    {
        return $this === self::Due || $this === self::Overdue;
    }
}
