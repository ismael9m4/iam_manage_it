<?php

namespace App\Models;

use App\Enums\ChargeStatus;
use App\Enums\FinancialMovementType;
use App\Models\Concerns\HasUlid;
use Database\Factories\FinancialMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ledger financiero INMUTABLE (D012/D013/D016).
 * Solo INSERT; las correcciones se hacen con un nuevo movimiento vinculado
 * (corrects_movement_id + correction_kind). Nunca UPDATE ni DELETE.
 */
class FinancialMovement extends Model
{
    /** @use HasFactory<FinancialMovementFactory> */
    use HasFactory, HasUlid;

    // El ledger no tiene updated_at (append-only); created_at sí es gestionado.
    public const UPDATED_AT = null;

    protected $fillable = [
        'ulid',
        'client_id',
        'type',
        'subtype',
        'amount',
        'currency',
        'occurred_at',
        'concept',
        'reference',
        'affiliation_id',
        'period_year',
        'period_month',
        'due_date',
        'payment_method_id',
        'payment_metadata',
        'charge_status',
        'corrects_movement_id',
        'correction_kind',
        'refund_id',
        'idempotency_key',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => FinancialMovementType::class,
            'charge_status' => ChargeStatus::class,
            'amount' => 'decimal:2',
            'occurred_at' => 'datetime',
            'due_date' => 'date',
            'period_year' => 'integer',
            'period_month' => 'integer',
            'payment_metadata' => 'json',
            'idempotency_key' => 'string',
            'created_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function affiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function corrects(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrects_movement_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(self::class, 'corrects_movement_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'charge_movement_id');
    }

    /** Asignaciones en las que este movimiento es fuente (payment/credit). */
    public function sourceAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'source_movement_id');
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function isCharge(): bool
    {
        return $this->type === FinancialMovementType::Charge;
    }

    /**
     * Importe efectivamente asignado a este cargo desde allocations (D014).
     * Considera reversiones: solo cuentan las allocations no revertidas.
     */
    public function paidAmount(): float
    {
        return (float) $this->allocations()->active()->sum('amount');
    }

    /**
     * Importe pendiente del cargo (usado para estado derivado, D014).
     */
    public function pendingAmount(): float
    {
        if (! $this->isCharge()) {
            return 0.0;
        }

        return (float) $this->amount - $this->paidAmount();
    }

    /**
     * Actualiza SOLO la caché charge_status (D014). Esa columna es recalculable y NO forma parte
     * de la verdad financiera, por lo que se permite su reescritura transaccional sin violar
     * el append-only del ledger (se hace vía query builder para sortear la guarda del modelo).
     */
    public function setChargeStatusCache(ChargeStatus $status): void
    {
        static::newQuery()->whereKey($this->getKey())->update(['charge_status' => $status->value]);
        $this->charge_status = $status;
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('Financial movements are append-only and cannot be updated.');
    }

    public function delete(): bool
    {
        throw new \LogicException('Financial movements are append-only and cannot be deleted.');
    }

    public function forceDelete(): bool
    {
        throw new \LogicException('Financial movements are append-only and cannot be force deleted.');
    }
}
