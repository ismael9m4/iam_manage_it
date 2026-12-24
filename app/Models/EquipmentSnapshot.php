<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Captura puntual de atributos técnicos en cambios importantes/relevamientos (D018).
 * snapshot jsonb; source_type/source_id opcional al registro que originó el relevamiento.
 */
class EquipmentSnapshot extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'equipment_id',
        'source_type',
        'source_id',
        'snapshot',
        'taken_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function takenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }
}
