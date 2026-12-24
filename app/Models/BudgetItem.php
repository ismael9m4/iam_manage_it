<?php

namespace App\Models;

use App\Enums\BudgetItemKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de presupuesto con valores SNAPSHOT (DATABASE.md §206–209, #27/#29).
 * Line total = round(unit_price * quantity * (1 - discount_pct/100), 2) calculado en
 * BudgetService. Una vez enviado el presupuesto los items son INMUTABLES (#29): el modelo
 * bloquea cualquier modificación/borrado en estados fuera de draft (defensa en profundidad;
 * la validación primaria vive en el servicio).
 */
class BudgetItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'budget_id',
        'kind',
        'spare_part_id',
        'equipment_id',
        'description',
        'currency',
        'scheduled_date',
        'duration_minutes',
        'quantity',
        'unit_price',
        'discount_pct',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'kind' => BudgetItemKind::class,
            'quantity' => 'integer',
            'currency' => 'string',
            'scheduled_date' => 'date',
            'duration_minutes' => 'integer',
            'unit_price' => 'decimal:2',
            'discount_pct' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (BudgetItem $item) {
            if ($item->budget && ! $item->budget->isEditable()) {
                throw new \LogicException('Los items de un presupuesto enviado o superior son inmutables (#29).');
            }
        });

        static::deleting(function (BudgetItem $item) {
            if ($item->budget && ! $item->budget->isEditable()) {
                throw new \LogicException('Los items de un presupuesto enviado o superior son inmutables (#29).');
            }
        });
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class, 'spare_part_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function scopeSparePart(Builder $query, string $sparePartCode): Builder
    {
        return $query->whereHas('sparePart', fn ($q) => $q->where('code', $sparePartCode));
    }
}
