<?php

namespace App\Policies;

use App\Models\ChatIdentity;
use App\Models\User;

/** RBAC del módulo Chat (convención chat.{action}). */
class ChatIdentityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('chat.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('chat.create');
    }

    public function update(User $user, ChatIdentity $identity): bool
    {
        return $user->hasPermissionTo('chat.update');
    }

    public function delete(User $user, ChatIdentity $identity): bool
    {
        return $user->hasPermissionTo('chat.delete');
    }
}
