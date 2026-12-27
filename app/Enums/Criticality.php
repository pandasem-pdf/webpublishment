<?php

namespace App\Enums;

enum Criticality: string
{
    case Critical = 'critical';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Critical => 'badge badge-critical',
            self::High => 'badge badge-high',
            self::Medium => 'badge badge-medium',
            self::Low => 'badge badge-low',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $item): array => [$item->value => $item->label()])->all();
    }
}
