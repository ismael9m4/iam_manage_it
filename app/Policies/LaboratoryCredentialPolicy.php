<?php

namespace App\Policies;

use App\Models\LaboratoryCredential;
use App\Models\User;

/**
 * RBAC de credenciales de laboratorio (D011, SECURITY.md).
 * CRUD con permisos del módulo laboratory; la REVELACIÓN exige permiso dedicado
 * laboratory.credentials.reveal (sensible, auditada).
 */
class LaboratoryCredentialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('laboratory.view');
    }

    public function view(User $user, LaboratoryCredential $credential): bool
    {
        return $user->hasPermissionTo('laboratory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('laboratory.create') || $user->hasPermissionTo('laboratory.update');
    }

    public function update(User $user, LaboratoryCredential $credential): bool
    {
        return $user->hasPermissionTo('laboratory.update');
    }

    public function delete(User $user, LaboratoryCredential $credential): bool
    {
        return $user->hasPermissionTo('laboratory.delete');
    }

    /**
     * Revelación: permiso específico laboratory.credentials.reveal (SECURITY.md).
     */
    public function reveal(User $user, LaboratoryCredential $credential): bool
    {
        return $user->hasPermissionTo('laboratory.credentials.reveal');
    }
}
