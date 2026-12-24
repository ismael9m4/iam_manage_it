<?php

namespace App\Policies;

use App\Models\LabelTemplate;
use App\Models\User;

/**
 * RBAC de plantillas de etiquetas (módulo qr_labels).
 * qr_labels.view (listar/ver), qr_labels.create, qr_labels.update.
 * La plantilla no se borra: active=false la oculta (no delete por consistencia de huella).
 */
class LabelTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('qr_labels.view');
    }

    public function view(User $user, LabelTemplate $template): bool
    {
        return $user->hasPermissionTo('qr_labels.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('qr_labels.create');
    }

    public function update(User $user, LabelTemplate $template): bool
    {
        return $user->hasPermissionTo('qr_labels.update');
    }
}
