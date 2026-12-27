<?php

namespace App\Enums;

enum SpareMovementType: string
{
    case Issue = 'issue';
    case Receipt = 'receipt';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Issue => 'Issue to job',
            self::Receipt => 'Stock receipt',
            self::Adjustment => 'Adjustment',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Issue => 'badge badge-open',
            self::Receipt => 'badge badge-closed',
            self::Adjustment => 'badge badge-submitted',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
