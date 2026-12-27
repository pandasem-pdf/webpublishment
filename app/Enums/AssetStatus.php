<?php

namespace App\Enums;

enum AssetStatus: string
{
    case InService = 'in_service';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::InService => 'In service',
            self::Withdrawn => 'Withdrawn',
        };
    }

    public function badgeClass(): string
    {
        return $this === self::InService ? 'badge badge-closed' : 'badge badge-incomplete';
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }
}
