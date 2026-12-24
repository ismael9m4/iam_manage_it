<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

/**
 * POST-F9 #4: alcance mínimo del módulo Organizaciones.
 * Entidad global de multiempresa (D009/D024): el rol admin gestiona organizaciones
 * (datos de identidad, contacto y textos legales). Sin alcance por modelo: cualquier
 * admin ve/trabaja todas las organizaciones (no hay multi-tenant de datos aún).
 */
class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('organizations.view');
    }

    public function view(User $user, Organization $organization): bool
    {
        return $user->hasPermissionTo('organizations.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('organizations.create');
    }

    public function update(User $user, Organization $organization): bool
    {
        return $user->hasPermissionTo('organizations.update');
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $user->hasPermissionTo('organizations.delete');
    }
}
