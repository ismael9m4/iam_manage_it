<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aplicación append-only de un movimiento fuente (payment/credit) contra un cargo (D019→finanzas).
 * La fuente de verdad de "qué parte de un pago pagó qué cargo".
 * Corrección de una asignación errónea: nueva fila con `reverses_allocation_id` (nunca delete).
 */
class PaymentAllocation extends Model
{
    /** @use HasFactory<PaymentAllocationFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'charge_movement_id',
        'source_movement_id',
        'amount',
        'allocated_by',
        'allocated_at',
        'notes',
        'reverses_allocation_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'allocated_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Asignaciones "activas" (append-only): excluye las filas de reversión y las asignaciones
     * originales que ya fueron revertidas. Estas son las únicas que cuentan para el neto
     * de un cargo/fuente (D013/D014).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('reverses_allocation_id')
            ->whereNotIn('id', function ($q) {
                $q->select('reverses_allocation_id')
                    ->from('payment_allocations')
                    ->whereNotNull('reverses_allocation_id');
            });
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(FinancialMovement::class, 'charge_movement_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(FinancialMovement::class, 'source_movement_id');
    }

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    public function reversedAllocation(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_allocation_id');
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('Payment allocations are append-only and cannot be updated.');
    }

    public function delete(): bool
    {
        throw new \LogicException('Payment allocations are append-only and cannot be deleted.');
    }

    public function forceDelete(): bool
    {
        throw new \LogicException('Payment allocations are append-only and cannot be force deleted.');
    }
}
