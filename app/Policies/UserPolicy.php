<?php

namespace App\Policies;

use App\Models\User;

/**
 * RBAC de usuarios del sistema (Fase 9-A, D037/D038).
 * Convención administration.users.{view,create,update} y administration.roles.assign.
 * No existe `delete`: la baja de un usuario es vía `active=false` (toggleActive).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('administration.users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermissionTo('administration.users.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('administration.users.create');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermissionTo('administration.users.update');
    }

    /**
     * Asignación de roles usuario<->rol (D038). Solo lo poseen admin/super_admin.
     */
    public function assignRoles(User $user): bool
    {
        return $user->hasPermissionTo('administration.roles.assign');
    }
}
