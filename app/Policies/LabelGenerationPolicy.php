<?php

namespace App\Policies;

use App\Models\LabelGeneration;
use App\Models\User;

/**
 * RBAC de generaciones de etiquetas (módulo qr_labels).
 * qr_labels.view (ver/detalle) y qr_labels.create (generar).
 * Las generaciones son APPEND-ONLY (#65): no hay update/delete.
 */
class LabelGenerationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('qr_labels.view');
    }

    public function view(User $user, LabelGeneration $generation): bool
    {
        return $user->hasPermissionTo('qr_labels.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('qr_labels.create');
    }
}
