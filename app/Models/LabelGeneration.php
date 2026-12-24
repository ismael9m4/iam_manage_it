<?php

namespace App\Models;

use App\Enums\LabelKind;
use App\Models\Concerns\HasUlid;
use Database\Factories\LabelGenerationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Solicitud append-only de generación de etiquetas (#65, D021: sin máquina de estados).
 * Representa una instancia de solicitud realizada desde el sistema: quién, cuándo, qué
 * criterios, cuántas copias, tamaño y formato de salida (DATABASE.md §277).
 * NO se editó ni elimina: update/delete lanzan LogicException (registro inmutable).
 */
class LabelGeneration extends Model
{
    /** @use HasFactory<LabelGenerationFactory> */
    use HasFactory, HasUlid;

    public const UPDATED_AT = null;

    protected $fillable = [
        'template_id',
        'kind',
        'requested_by',
        'criteria',
        'copies',
        'size_preset',
        'output_format',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'criteria' => 'json',
            'copies' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function kindLabel(): string
    {
        return LabelKind::from($this->kind)?->label() ?? $this->kind;
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LabelTemplate::class, 'template_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabelGenerationItem::class, 'generation_id');
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('label_generations es append-only (#65, D021): update bloqueado.');
    }

    public function delete(): ?bool
    {
        throw new \LogicException('label_generations es append-only (#65, D021): delete bloqueado.');
    }
}
