<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

/**
 * RBAC de proveedores de repuestos (módulo SpareParts). Convención spare_parts.{action}.
 */
class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('spare_parts.view');
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->hasPermissionTo('spare_parts.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('spare_parts.create');
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->hasPermissionTo('spare_parts.update');
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->hasPermissionTo('spare_parts.delete');
    }
}
