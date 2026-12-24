<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de asignaciones de especialista (D019) — APPEND-ONLY y FUENTE DE VERDAD
 * del especialista vigente. El especialista actual se resuelve por la fila con
 * unassigned_at IS NULL (índice parcial). services NO repite specialist_id (D019).
 *
 * Nunca se borra ni se muta el contenido de una fila: una asignación se "cierra"
 * seteando unassigned_at + reason (operación de cierre de vigencia, no destrucción).
 */
class ServiceAssignment extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'service_id',
        'specialist_id',
        'assigned_by',
        'assigned_at',
        'unassigned_at',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'unassigned_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function isCurrent(): bool
    {
        return $this->unassigned_at === null;
    }

    public function delete(): bool
    {
        throw new \LogicException('Service assignments are append-only and cannot be deleted.');
    }

    public function forceDelete(): bool
    {
        throw new \LogicException('Service assignments are append-only and cannot be force deleted.');
    }

    /**
     * Solo permite cerrar una asignación vigente (unassigned_at/reason) o anular un cierre
     * erróneo; jamás reescribe el historial de una fila ya cerrada ni cambia el especialista.
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        $allowed = ['unassigned_at', 'reason'];
        $keys = array_keys($attributes);

        if ($this->unassigned_at !== null && isset($attributes['unassigned_at'])
            && $attributes['unassigned_at'] !== null && $this->unassigned_at->notEqualTo($attributes['unassigned_at'])) {
            throw new \LogicException('Service assignments are append-only: cannot rewrite a closed assignment.');
        }

        if (array_diff($keys, $allowed) !== []) {
            throw new \LogicException('Service assignments are append-only: only unassigned_at/reason can change.');
        }

        return parent::update($attributes, $options);
    }
}
