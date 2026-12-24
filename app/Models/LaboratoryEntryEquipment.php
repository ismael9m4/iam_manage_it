<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Puente N:M entre LaboratoryEntry y Equipment (D011): condición física de ingreso
 * por equipo, condición de egreso y observaciones. UNIQUE(entry_id, equipment_id).
 * Los accesorios entregados con ese equipo viven en laboratory_entry_items.
 */
class LaboratoryEntryEquipment extends Model
{
    use HasFactory;

    protected $table = 'laboratory_entry_equipment';

    public $timestamps = false;

    protected $fillable = [
        'laboratory_entry_id',
        'equipment_id',
        'condition_in',
        'condition_out',
        'observations',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(LaboratoryEntry::class, 'laboratory_entry_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LaboratoryEntryItem::class, 'laboratory_entry_equipment_id');
    }
}
