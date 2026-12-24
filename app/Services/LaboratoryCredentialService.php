<?php

namespace App\Services;

use App\Models\LaboratoryCredential;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * CRUD y revelación de credenciales de laboratorio (D011, SECURITY.md).
 * Las credenciales pertenecen al EQUIPO (no al ingreso); se cifran con cast Laravel
 * `encrypted`. La revelación exige permiso laboratory.credentials.reveal y audita
 * cada consulta.
 */
class LaboratoryCredentialService
{
    /**
     * Alta de credencial. Se cifra automáticamente en reposo (cast encrypted).
     */
    public function create(array $data, ?User $user): LaboratoryCredential
    {
        return DB::transaction(function () use ($data, $user) {
            $credential = LaboratoryCredential::create([
                'equipment_id' => (int) $data['equipment_id'],
                'label' => $data['label'],
                'username_encrypted' => $data['username'] ?? null,
                'secret_encrypted' => $data['secret'],
                'notes_encrypted' => $data['notes'] ?? null,
                'created_by' => $user?->id,
                'updated_by' => $user?->id,
            ]);

            AuditLogger::log('laboratory.credentials.create', 'laboratory', $credential, null,
                ['equipment_id' => $credential->equipment_id, 'label' => $credential->label],
                'Alta de credencial de laboratorio', request());

            return $credential;
        });
    }

    /**
     * Actualización de credencial.
     */
    public function update(LaboratoryCredential $credential, array $data, ?User $user): LaboratoryCredential
    {
        return DB::transaction(function () use ($credential, $data, $user) {
            $old = ['equipment_id' => $credential->equipment_id, 'label' => $credential->label];

            $credential->update([
                'label' => $data['label'] ?? $credential->label,
                'username_encrypted' => $data['username'] ?? $credential->username_encrypted,
                'secret_encrypted' => $data['secret'] ?? $credential->secret_encrypted,
                'notes_encrypted' => $data['notes'] ?? $credential->notes_encrypted,
                'updated_by' => $user?->id,
            ]);

            AuditLogger::log('laboratory.credentials.update', 'laboratory', $credential, $old,
                ['equipment_id' => $credential->equipment_id, 'label' => $credential->label],
                'Modificación de credencial de laboratorio', request());

            return $credential;
        });
    }

    /**
     * Revelación de credencial: SOLO expone los valores descifrados en la respuesta,
     * registra auditoría (SECURITY.md). El descifrado ocurre automáticamente vía cast
     * encrypted al acceder a los atributos.
     */
    public function reveal(LaboratoryCredential $credential, ?User $user): LaboratoryCredential
    {
        // Forzar descifrado forzando acceso a atributos cifrados.
        $_ = $credential->username_encrypted;
        $_ = $credential->secret_encrypted;
        $_ = $credential->notes_encrypted;

        AuditLogger::log('laboratory.credentials.reveal', 'laboratory', $credential,
            null, ['equipment_id' => $credential->equipment_id, 'label' => $credential->label],
            'Revelación de credencial de laboratorio', request());

        return $credential;
    }
}
