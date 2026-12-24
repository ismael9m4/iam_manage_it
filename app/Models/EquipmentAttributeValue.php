<?php

namespace App\Models;

use App\Enums\AttributeDataType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Valor de un atributo dinámico de un equipo, en columna TIPADA según data_type
 * (equipment_attribute_values, DATABASE.md). UNIQUE(equipment_id, definition_id).
 */
class EquipmentAttributeValue extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'equipment_id',
        'definition_id',
        'value_text',
        'value_decimal',
        'value_date',
        'value_boolean',
    ];

    protected function casts(): array
    {
        return [
            'value_decimal' => 'decimal:2',
            'value_date' => 'date',
            'value_boolean' => 'boolean',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(EquipmentAttributeDefinition::class, 'definition_id');
    }

    /**
     * Valor tipado según data_type de la definición.
     */
    public function getValueAttribute(): mixed
    {
        if ($this->relationLoaded('definition') || $this->definition) {
            return match ($this->definition->data_type) {
                AttributeDataType::Boolean => $this->value_boolean,
                AttributeDataType::Date => $this->value_date?->toDateString(),
                AttributeDataType::Decimal => $this->value_decimal,
                default => $this->value_text,
            };
        }

        return $this->value_text;
    }
}
