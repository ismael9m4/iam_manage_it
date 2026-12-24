<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use App\Support\Branding;
use Illuminate\Support\Facades\DB;

/**
 * POST-F9 #4: ciclo de vida de Organizaciones (multiempresa, D009/D024).
 * Invariante documentado en Support\Branding: "como máximo UNA organización activa"
 * (la marca de documentos/sitckers/QR se resuelve a la primera activa por id).
 * El destroy es físico pero está protegido: no se puede eliminar una organización
 * que tenga usuarios asignados (users.organization_id es nullOnDelete y los usuarios
 * requieren organización para crearse/editarse).
 */
class OrganizationService
{
    public function create(array $data, ?User $user = null): Organization
    {
        return DB::transaction(function () use ($data, $user) {
            $this->enforceSingleActive($data);

            $organization = Organization::create($data);

            AuditLogger::log(
                action: 'organizations.organization.created',
                module: 'organizations',
                subject: $organization,
                valuesAfter: $organization->getAttributes(),
                request: $user ? request() : null,
            );

            return $organization;
        });
    }

    public function update(Organization $organization, array $data, ?User $user = null): Organization
    {
        return DB::transaction(function () use ($organization, $data, $user) {
            $this->enforceSingleActive($data, $organization->id);

            $old = $organization->getAttributes();
            $organization->update($data);

            // La marca resuelta en documentos/stickers/QR puede cambiar tras editar la activa.
            Branding::reset();

            AuditLogger::log(
                action: 'organizations.organization.updated',
                module: 'organizations',
                subject: $organization,
                valuesBefore: $old,
                valuesAfter: $organization->getAttributes(),
                request: $user ? request() : null,
            );

            return $organization;
        });
    }

    public function destroy(Organization $organization, ?User $user = null): void
    {
        DB::transaction(function () use ($organization, $user) {
            if ($organization->users()->exists()) {
                throw new \LogicException('No se puede eliminar una organización que tiene usuarios asignados. Reasígnelos a otra organización o désela de baja con "active = false".');
            }

            AuditLogger::log(
                action: 'organizations.organization.deleted',
                module: 'organizations',
                subject: $organization,
                valuesBefore: $organization->getAttributes(),
                request: $user ? request() : null,
            );

            $organization->delete();

            Branding::reset();
        });
    }

    protected function enforceSingleActive(array &$data, ?int $ignoredId = null): void
    {
        if (empty($data['active'])) {
            return;
        }

        $data['active'] = true;

        Organization::query()
            ->where('active', true)
            ->when($ignoredId !== null, fn ($q) => $q->whereKeyNot($ignoredId))
            ->update(['active' => false]);
    }
}
