<?php

namespace App\Enums;

enum Role: string
{
    case ChiefEngineer = 'chief_engineer';
    case Technician = 'technician';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::ChiefEngineer => 'Chief Engineer',
            self::Technician => 'Technician',
            self::Viewer => 'Viewer',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ChiefEngineer => 'badge badge-chief',
            self::Technician => 'badge badge-tech',
            self::Viewer => 'badge badge-viewer',
        };
    }

    public function canMaintain(): bool
    {
        return $this === self::ChiefEngineer || $this === self::Technician;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $role): array => [$role->value => $role->label()])->all();
    }
}
