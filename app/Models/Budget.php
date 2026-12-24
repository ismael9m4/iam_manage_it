<?php

namespace App\Models;

use App\Enums\BudgetStatus;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Presupuesto (PRE-000001, D017). GENÉRICO: no exige cliente ni equipo (#27 + POST-F9 UI/Budgets).
 *
 * Destinatario: `client_id` (cliente registrado, NULLABLE) **o** `client_name` (texto libre);
 * mutuamente excluyentes. Si no hay cliente seleccionado se conserva el texto libre (D066).
 *
 * Items SNAPSHOT inmutables (#27/#29); estados según STATE-MACHINES.md Budget.
 * Totales NUNCA se re-calculan retroactivamente (#27/#29, DATABASE.md §Presupuestos).
 */
class Budget extends Model
{
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'number',
        'client_id',
        'client_name',
        'equipment_id',
        'service_id',
        'laboratory_entry_id',
        'issue_date',
        'valid_until',
        'payment_terms',
        'status',
        'currency',
        'subtotal',
        'discount_total',
        'tax_rate',
        'tax_amount',
        'total',
        'notes',
        'created_by',
        'updated_by',
        'approved_by',
        'approved_at',
        'converted_service_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => BudgetStatus::class,
            'issue_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function laboratoryEntry(): BelongsTo
    {
        return $this->belongsTo(LaboratoryEntry::class, 'laboratory_entry_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class)->orderBy('id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(BudgetStatusHistory::class)->orderBy('created_at');
    }

    public function convertedService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'converted_service_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Destinatario del presupuesto: cliente registrado si existe; si no, el texto
     * libre capturado (D066). No inventa relaciones: es una etiqueta de solo lectura.
     */
    public function clientLabel(): string
    {
        if ($this->client) {
            return (string) $this->client->displayName();
        }

        $free = trim((string) $this->client_name);

        return $free !== '' ? $free : 'Sin cliente';
    }

    /**
     * Destinatario real: solo el cliente registrado (usado por conversión a servicio).
     */
    public function hasRegisteredClient(): bool
    {
        return $this->client_id !== null;
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return $this->status === BudgetStatus::Draft;
    }

    public function isSent(): bool
    {
        return $this->status === BudgetStatus::Sent;
    }

    public function isApproved(): bool
    {
        return $this->status === BudgetStatus::Approved;
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    /**
     * Los items SON inmutables una vez enviado el presupuesto (#29); edición/borrado de
     * items y datos descriptivos solo en draft.
     */
    public function isEditable(): bool
    {
        return $this->isDraft();
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeForClient(Builder $query, ?int $clientId): Builder
    {
        return $clientId ? $query->where('client_id', $clientId) : $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $builder) use ($like) {
            $builder->where('number', 'like', $like)
                ->orWhere('client_name', 'like', $like);
        });
    }
}
