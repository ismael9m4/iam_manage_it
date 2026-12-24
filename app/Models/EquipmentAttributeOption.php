<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Opción de un atributo de tipo enum (equipment_attribute_options, DATABASE.md). */
class EquipmentAttributeOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'definition_id',
        'value',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(EquipmentAttributeDefinition::class, 'definition_id');
    }
}
