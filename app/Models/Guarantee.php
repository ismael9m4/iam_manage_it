<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Database\Factories\GuaranteeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Garantía de un servicio (DOMAIN.md §83–85, DATABASE.md §215–219, D021).
 * end_date SE CALCULA (fin del servicio + período) y se almacena;
 * "próxima a vencer"/"vencida" son DERIVADOS de fecha (never se almacenan).
 */
class Guarantee extends Model
{
    /** @use HasFactory<GuaranteeFactory> */
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'service_id',
        'equipment_id',
        'client_id',
        'start_date',
        'period_value',
        'period_unit',
        'end_date',
        'status',
        'annulled_at',
        'annulled_reason',
        'annulled_by',
        'sticker_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'period_value' => 'integer',
            'end_date' => 'date',
            'annulled_at' => 'datetime',
            'sticker_generated_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function annulledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annulled_by');
    }

    /**
     * Derivadas por fecha (D021): próximas a vencer (dentro de los próximos N días) / vencidas.
     */
    public function isExpired(): bool
    {
        return $this->status === 'active' && $this->end_date->isBefore(today());
    }

    public function isExpiring(int $withinDays = 30): bool
    {
        return $this->status === 'active'
            && ! $this->isExpired()
            && $this->end_date->lte(today()->addDays($withinDays));
    }

    public function stateLabel(): string
    {
        if ($this->status === 'annulled') {
            return 'Anulada';
        }

        if ($this->isExpired()) {
            return 'Vencida';
        }

        if ($this->isExpiring()) {
            return 'Próxima a vencer';
        }

        return 'Vigente';
    }
}
