<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

/**
 * RBAC de archivos adjuntos (D026, SECURITY.md Archivos).
 * La descarga exige ver el registro padre: la autorización del attachment se delega
 * al permiso del módulo propietario (equipment.view / clients.view / services.view /
 * laboratory.view / budgets.view). Eliminar = permiso delete del módulo propietario.
 */
class AttachmentPolicy
{
    protected function moduleViewPermission(Attachment $attachment): string
    {
        return $this->modulePermission($attachment, 'view');
    }

    protected function moduleDeletePermission(Attachment $attachment): string
    {
        return $this->modulePermission($attachment, 'delete');
    }

    protected function modulePermission(Attachment $attachment, string $action): string
    {
        return match (true) {
            str_ends_with($attachment->attachable_type, 'Client') => "clients.{$action}",
            str_ends_with($attachment->attachable_type, 'Equipment') => "equipment.{$action}",
            str_ends_with($attachment->attachable_type, 'Service') => "services.{$action}",
            str_ends_with($attachment->attachable_type, 'LaboratoryEntry') => "laboratory.{$action}",
            str_ends_with($attachment->attachable_type, 'Budget') => "budgets.{$action}",
            default => 'attachments.view',
        };
    }

    public function view(User $user, Attachment $attachment): bool
    {
        return $user->hasPermissionTo($this->moduleViewPermission($attachment));
    }

    public function create(User $user): bool
    {
        return true; // La acción específica la valida AttachmentService.assertBusinessRule
        // (vierte al permiso view del módulo padre).
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $user->hasPermissionTo($this->moduleDeletePermission($attachment));
    }
}
