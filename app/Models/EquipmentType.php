<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Tipo configurable de activo. En Fase 1 se usa como base para los límites
 * por tipo de equipo de los planes (plan_items, D023). El resto del dominio
 * Equipment (atributos dinámicos, etc.) pertenece a Fase 3.
 */
class EquipmentType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(PlanItem::class);
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function attributeDefinitions(): HasMany
    {
        return $this->hasMany(EquipmentAttributeDefinition::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    protected static function booted(): void
    {
        static::saving(function (EquipmentType $type) {
            if (! $type->slug) {
                $type->slug = Str::slug($type->name);
            }
        });
    }
}
