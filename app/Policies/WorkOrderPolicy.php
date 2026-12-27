<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WorkOrder $order): bool
    {
        return match ($user->role) {
            Role::ChiefEngineer => true,
            Role::Viewer => true,
            Role::Technician => $order->assigned_to === $user->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->isChiefEngineer();
    }

    public function assign(User $user, WorkOrder $order): bool
    {
        return $user->isChiefEngineer() && $order->isActive();
    }

    public function start(User $user, WorkOrder $order): bool
    {
        return $this->canPerformAssignedWork($user, $order);
    }

    public function submit(User $user, WorkOrder $order): bool
    {
        return $this->canPerformAssignedWork($user, $order);
    }

    public function returnToProgress(User $user, WorkOrder $order): bool
    {
        return $user->isChiefEngineer();
    }

    public function close(User $user, WorkOrder $order): bool
    {
        return $user->isChiefEngineer();
    }

    public function issueSpare(User $user, WorkOrder $order): bool
    {
        return $this->canPerformAssignedWork($user, $order);
    }

    public function update(User $user, WorkOrder $order): bool
    {
        return false;
    }

    public function delete(User $user, WorkOrder $order): bool
    {
        return false;
    }

    private function canPerformAssignedWork(User $user, WorkOrder $order): bool
    {
        if ($user->isChiefEngineer()) {
            return true;
        }

        return $user->isTechnician() && $order->assigned_to === $user->id;
    }
}
