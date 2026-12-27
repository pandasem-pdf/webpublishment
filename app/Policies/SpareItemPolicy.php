<?php

namespace App\Policies;

use App\Models\SpareItem;
use App\Models\User;

class SpareItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SpareItem $spare): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isChiefEngineer();
    }

    public function update(User $user, SpareItem $spare): bool
    {
        return $user->isChiefEngineer();
    }

    public function adjust(User $user, SpareItem $spare): bool
    {
        return $user->isChiefEngineer();
    }

    public function delete(User $user, SpareItem $spare): bool
    {
        return false;
    }
}
