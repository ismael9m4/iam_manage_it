<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Operaciones de administración de usuarios (Fase 9-A, D037/D038).
 *
 * Guardas de seguridad (regla funcional nueva, documentada en DECISIONS.md D038):
 * - Solo un usuario con rol `super_admin` puede asignar/quitar el rol `super_admin`.
 * - No se puede desactivar/quitar el ÚLTIMO super_admin activo del sistema.
 * - Un usuario no puede desactivarse a sí mismo.
 * Justificación: evita dejar el sistema sin administradores (lockout) y
 * evita escalada de privilegios vía este panel (no existe un segundo sistema).
 */
class UserAdminService
{
    public function create(User $actor, array $data): User
    {
        return DB::transaction(function () use ($actor, $data) {
            $user = User::create([
                'organization_id' => $data['organization_id'],
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'active' => $data['active'] ?? true,
            ]);

            // El cast `hashed` del modelo resuelve el hash; nunca se persiste texto plano.
            if ($actor->hasPermissionTo('administration.roles.assign')) {
                $this->syncRoles($actor, $user, $data['roles'] ?? []);
            }

            AuditLogger::log('administration.users.create', 'administration', $user,
                null, $user->getAttributes(), 'Alta de usuario', request());

            return $user;
        });
    }

    public function update(User $actor, User $user, array $data): User
    {
        return DB::transaction(function () use ($actor, $user, $data) {
            $old = $user->getAttributes();

            $active = filter_var($data['active'] ?? true, FILTER_VALIDATE_BOOLEAN);

            $this->guardActiveTransition($actor, $user, $active);

            $payload = [
                'organization_id' => $data['organization_id'],
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'active' => $active,
            ];

            if (! empty($data['password'])) {
                // Hash via cast `hashed` del modelo.
                $payload['password'] = $data['password'];
            }

            $user->fill($payload)->save();

            if ($actor->hasPermissionTo('administration.roles.assign')) {
                $this->syncRoles($actor, $user, $data['roles'] ?? []);
            }

            AuditLogger::log('administration.users.update', 'administration', $user,
                $old, $user->getAttributes(), 'Modificación de usuario', request());

            return $user;
        });
    }

    /**
     * Activar/desactivar usuario (baja lógica vía active, no `delete`).
     */
    public function toggleActive(User $actor, User $user): User
    {
        $newActive = ! $user->active;

        $this->guardActiveTransition($actor, $user, $newActive);

        $user->update(['active' => $newActive]);

        AuditLogger::log(
            'administration.users.active_updated',
            'administration',
            $user,
            ['active' => ! $newActive],
            ['active' => $newActive],
            $newActive ? 'Usuario reactivado' : 'Usuario desactivado',
            request()
        );

        return $user;
    }

    /**
     * Reset de contraseña vía mecanismo seguro existente (password broker):
     * envía enlace por email; el usuario elige su nueva contraseña.
     */
    public function sendPasswordReset(User $user): void
    {
        $status = Password::broker()->sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => 'No se pudo enviar el enlace de restablecimiento de contraseña.',
            ]);
        }

        AuditLogger::log(
            'administration.users.password_reset',
            'administration',
            $user,
            null,
            null,
            'Enlace de restablecimiento de contraseña enviado',
            request()
        );
    }

    /**
     * Asignación usuario<->rol con guardas de escalada y lockout (D038).
     */
    protected function syncRoles(User $actor, User $user, array $roleIds): void
    {
        $newNames = Role::whereIn('id', $roleIds)->pluck('name');
        $currentNames = $user->roles()->pluck('name');

        $addsSuperAdmin = $newNames->contains('super_admin') && ! $currentNames->contains('super_admin');
        $removesSuperAdmin = $currentNames->contains('super_admin') && ! $newNames->contains('super_admin');

        $actorIsSuperAdmin = $actor->hasRole('super_admin');

        if (($addsSuperAdmin || $removesSuperAdmin) && ! $actorIsSuperAdmin) {
            throw ValidationException::withMessages([
                'roles' => 'Solo un usuario con rol super_admin puede asignar o quitar el rol super_admin.',
            ]);
        }

        if ($removesSuperAdmin && $user->active && $this->countActiveSuperAdmins() <= 1) {
            throw ValidationException::withMessages([
                'roles' => 'No puedes quitar el rol super_admin al último super_admin activo.',
            ]);
        }

        $user->roles()->sync($roleIds);
    }

    protected function guardActiveTransition(User $actor, User $user, bool $newActive): void
    {
        if (! $newActive && $actor->is($user)) {
            throw ValidationException::withMessages([
                'active' => 'No puedes desactivar tu propio usuario.',
            ]);
        }

        if (! $newActive && $user->hasRole('super_admin') && $this->countActiveSuperAdmins() <= 1) {
            throw ValidationException::withMessages([
                'active' => 'No puedes desactivar al último super_admin activo.',
            ]);
        }
    }

    protected function countActiveSuperAdmins(): int
    {
        return User::query()
            ->where('active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))
            ->count();
    }
}
