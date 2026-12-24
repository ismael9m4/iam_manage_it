<?php

namespace App\Models;

use App\Enums\AttributeDataType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Definición de atributo dinámico por tipo de equipo (DATABASE.md, MODULES.md).
 * Tipo declarativo; los valores se almacenan en columnas tipadas (EquipmentAttributeValue).
 */
class EquipmentAttributeDefinition extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_type_id',
        'key',
        'label',
        'data_type',
        'unit',
        'required',
        'sort_order',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'required' => 'boolean',
            'sort_order' => 'integer',
            'active' => 'boolean',
            'data_type' => AttributeDataType::class,
        ];
    }

    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentType::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(EquipmentAttributeOption::class, 'definition_id');
    }
}
