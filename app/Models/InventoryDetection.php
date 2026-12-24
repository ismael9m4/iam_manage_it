<?php

namespace App\Models;

use App\Enums\DetectionSource;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Detección de inventario. `equipment_id` NULL = detectado pero NO identificado.
 */
class InventoryDetection extends Model
{
    use HasFactory;
    use HasUlid;

    protected $fillable = [
        'source', 'detected_at', 'raw_identifier', 'equipment_id', 'site_id', 'client_id',
        'note', 'created_by',
    ];

    /**
     * Append-only (D092): sólo puede pasar de "detectada" a "identificada" una vez.
     * PostgreSQL lo refuerza con un trigger.
     */
    protected static function booted(): void
    {
        static::updating(function (InventoryDetection $detection) {
            $dirty = array_keys($detection->getDirty());
            $allowed = ['equipment_id', 'updated_at'];
            if (array_diff($dirty, $allowed) !== []
                || ($detection->getOriginal('equipment_id') !== null && $detection->isDirty('equipment_id'))) {
                throw new \LogicException('Una detección de inventario no puede reescribirse.');
            }
        });

        static::deleting(function () {
            throw new \LogicException('Las detecciones de inventario son append-only.');
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected function casts(): array
    {
        return [
            'source' => DetectionSource::class,
            'detected_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Cobertura = detección identificada CON responsable vigente (D077).
     */
    public function isCovered(): bool
    {
        return $this->equipment_id !== null
            && $this->equipment?->currentResponsibility !== null;
    }
}
