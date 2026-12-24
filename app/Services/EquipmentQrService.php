<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\EquipmentHistory;
use App\Models\QrIdentity;
use App\Models\User;

/**
 * Identidad QR 1—1 con el equipo (D007/D017).
 * El token es opaco (base64url de 32 bytes); la identidad del equipo nunca cambia.
 * Rotación/revocación = acciones administrativas auditables.
 */
class EquipmentQrService
{
    /**
     * Genera el token opaco (32 bytes) en base64url sin padding (CHAR(43)).
     */
    public function token(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(QrIdentity::PUBLIC_BYTES)), '+/', '-_'), '=');
    }

    /**
     * Garantiza que el equipo tenga su identidad QR (1—1). Idempotente.
     */
    public function ensure(Equipment $equipment): QrIdentity
    {
        $existing = $equipment->qrIdentity()->first();

        if ($existing) {
            return $existing;
        }

        $token = $this->token();
        $urlPath = '/e/'.$token;

        return QrIdentity::create([
            'equipment_id' => $equipment->id,
            'public_token' => $token,
            'url_path' => $urlPath,
            'created_at' => now(),
        ]);
    }

    /**
     * Rota el token (regeneración). La identidad del equipo no cambia; se conserva el anterior.
     */
    public function rotate(Equipment $equipment, ?User $user = null): QrIdentity
    {
        $qr = $this->ensure($equipment);
        $oldToken = $qr->public_token;
        $newToken = $this->token();
        $urlPath = '/e/'.$newToken;

        $qr->update([
            'public_token' => $newToken,
            'url_path' => $urlPath,
            'previous_token' => $oldToken,
            'rotated_at' => now(),
            'revoked_at' => null,
        ]);

        EquipmentHistory::create([
            'equipment_id' => $equipment->id,
            'occurred_at' => now(),
            'event_type' => 'equipment.qr.rotated',
            'title' => 'Token QR rotado',
            'source_type' => Equipment::class,
            'source_id' => (string) $equipment->id,
            'actor_user_id' => $user?->id,
            'metadata' => ['rotated' => true],
        ]);

        AuditLogger::log(
            'equipment.qr.rotated', 'equipment', $equipment,
            ['public_token' => '[REDACTED]'], ['public_token' => '[REDACTED]'], 'Rotación de token QR', request(),
        );

        return $qr->refresh();
    }
}
