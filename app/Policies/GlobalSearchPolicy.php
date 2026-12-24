<?php

namespace App\Policies;

use App\Models\User;

/**
 * Autorización de la búsqueda global (#35). El permiso `reports.search` es el
 * único habilitador; cada resultado respeta además el permiso de módulo del tipo
 * (lo filtra GlobalSearchService).
 */
class GlobalSearchPolicy
{
    public function view(User $user): bool
    {
        return $user->hasPermissionTo('reports.search');
    }
}
