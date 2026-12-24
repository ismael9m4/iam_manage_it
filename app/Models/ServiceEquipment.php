<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Puente N:M entre Service y Equipment (DATABASE.md service_equipment).
 */
class ServiceEquipment extends Pivot
{
    use HasFactory;

    public $incrementing = true;

    public $timestamps = false;

    protected $table = 'service_equipment';

    protected $fillable = [
        'service_id',
        'equipment_id',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
