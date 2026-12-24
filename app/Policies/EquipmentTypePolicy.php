<?php

namespace App\Policies;

use App\Models\EquipmentType;
use App\Models\User;

class EquipmentTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('affiliations.view');
    }

    public function view(User $user, EquipmentType $equipmentType): bool
    {
        return $user->hasPermissionTo('affiliations.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('affiliations.create');
    }

    public function update(User $user, EquipmentType $equipmentType): bool
    {
        return $user->hasPermissionTo('affiliations.update');
    }

    public function delete(User $user, EquipmentType $equipmentType): bool
    {
        return $user->hasPermissionTo('affiliations.delete');
    }
}
