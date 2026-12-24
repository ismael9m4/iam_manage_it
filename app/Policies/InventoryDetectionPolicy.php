<?php

namespace App\Policies;

use App\Models\InventoryDetection;
use App\Models\User;

class InventoryDetectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function view(User $user, InventoryDetection $detection): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('inventory.create');
    }

    public function update(User $user, InventoryDetection $detection): bool
    {
        return $user->hasPermissionTo('inventory.update');
    }

    public function delete(User $user, InventoryDetection $detection): bool
    {
        return $user->hasPermissionTo('inventory.delete');
    }

    public function export(User $user): bool
    {
        return $user->hasPermissionTo('inventory.export');
    }
}
