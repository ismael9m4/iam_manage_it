<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;

/**
 * RBAC de Settings (Fase 9-A, D040). Reutiliza permisos existentes
 * settings.view / settings.update (RolePermissionSeeder -> admin).
 */
class SettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('settings.view');
    }

    public function view(User $user, Setting $setting): bool
    {
        return $user->hasPermissionTo('settings.view');
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('settings.update');
    }
}
