<?php

namespace App\Enums;

enum TriggerType: string
{
    case Calendar = 'calendar';
    case Hours = 'hours';
    case Dual = 'dual';

    public function label(): string
    {
        return match ($this) {
            self::Calendar => 'Calendar',
            self::Hours => 'Running hours',
            self::Dual => 'Dual trigger',
        };
    }

    public function requiresCalendar(): bool
    {
        return $this === self::Calendar || $this === self::Dual;
    }

    public function requiresHours(): bool
    {
        return $this === self::Hours || $this === self::Dual;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
