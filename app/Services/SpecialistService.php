<?php

namespace App\Services;

use App\Models\Specialist;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones CRUD del módulo Specialists con auditoría.
 */
class SpecialistService
{
    public function create(array $data, ?User $user): Specialist
    {
        // POST-F9 #6: defensa en profundidad (los requests ya lo validan):
        // nombre obligatorio y al menos un contacto (phone O mobile) para el técnico.
        $this->assertContact($data);

        return DB::transaction(function () use ($data) {
            $specialist = Specialist::create($data);

            AuditLogger::log('specialists.create', 'specialists', $specialist, null,
                $specialist->getAttributes(), 'Alta de técnico', request());

            return $specialist;
        });
    }

    public function update(Specialist $specialist, array $data, ?User $user): Specialist
    {
        $this->assertContact(array_merge($specialist->only(['phone', 'mobile']), $data));

        return DB::transaction(function () use ($specialist, $data) {
            $old = $specialist->getAttributes();
            $specialist->fill($data)->save();

            AuditLogger::log('specialists.update', 'specialists', $specialist, $old,
                $specialist->getAttributes(), 'Modificación de técnico', request());

            return $specialist;
        });
    }

    protected function assertContact(array $data): void
    {
        $phone = trim((string) ($data['phone'] ?? ''));
        $mobile = trim((string) ($data['mobile'] ?? ''));

        if ($phone === '' && $mobile === '') {
            throw new \LogicException('El técnico debe tener al menos un teléfono o un móvil.');
        }
    }
}
