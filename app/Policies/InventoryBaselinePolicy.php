<?php

namespace App\Policies;

use App\Models\InventoryBaseline;
use App\Models\User;

class InventoryBaselinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('inventory.create');
    }

    public function delete(User $user, InventoryBaseline $baseline): bool
    {
        return $user->hasPermissionTo('inventory.delete');
    }
}
