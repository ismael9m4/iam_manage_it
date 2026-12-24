<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Accesorio entregado con un equipo concreto del ingreso (D011). Se verifica al egreso:
 * returned_at queda set cuando el accesorio se devuelve (#26).
 */
class LaboratoryEntryItem extends Model
{
    use HasFactory;

    protected $table = 'laboratory_entry_items';

    public $timestamps = false;

    protected $fillable = [
        'laboratory_entry_equipment_id',
        'name',
        'quantity',
        'condition',
        'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'returned_at' => 'datetime',
        ];
    }

    public function entryEquipment(): BelongsTo
    {
        return $this->belongsTo(LaboratoryEntryEquipment::class, 'laboratory_entry_equipment_id');
    }
}
