<?php

namespace App\Models;

use Database\Factories\LabelGenerationItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item de una generación de etiquetas: equipo y/o servicio al que se aplica (DATABASE.md §280).
 */
class LabelGenerationItem extends Model
{
    /** @use HasFactory<LabelGenerationItemFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'generation_id',
        'equipment_id',
        'service_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function generation(): BelongsTo
    {
        return $this->belongsTo(LabelGeneration::class, 'generation_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
