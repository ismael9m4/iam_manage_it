<?php

namespace App\Models;

use App\Enums\RefundReasonCategory;
use App\Enums\RefundStatus;
use App\Models\Concerns\HasUlid;
use Database\Factories\RefundFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reintegro con flujo pendiente→aprobado→realizado (STATE-MACHINES Refund, D021).
 * Aprobación/ejecución/rechazo/cancelación se gestionan vía RefundService (auditados).
 */
class Refund extends Model
{
    /** @use HasFactory<RefundFactory> */
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'client_id',
        'amount',
        'reason_category',
        'reason',
        'status',
        'payment_method_id',
        'reference',
        'requested_by',
        'approved_by',
        'approved_at',
        'executed_by',
        'executed_at',
        'rejected_reason',
        'cancelled_reason',
        'movement_id',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'reason_category' => RefundReasonCategory::class,
            'status' => RefundStatus::class,
            'approved_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(FinancialMovement::class, 'movement_id');
    }
}
