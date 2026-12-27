<?php

namespace App\Policies;

use App\Models\SpareMovement;
use App\Models\User;

class SpareMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SpareMovement $movement): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canMaintain();
    }

    public function update(User $user, SpareMovement $movement): bool
    {
        return false;
    }

    public function delete(User $user, SpareMovement $movement): bool
    {
        return false;
    }
}
