<?php

namespace App\Models;

use App\Enums\LaboratoryEntryStatus;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Orden de ingreso físico al laboratorio (LAB-000001, D017). Uno o VARIOS equipos
 * via laboratory_entry_equipment (D011); accesorios por equipo en laboratory_entry_items;
 * egreso cierra el ingreso con condiciones de salida por equipo (#26). (DOMAIN.md)
 */
class LaboratoryEntry extends Model
{
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'number',
        'client_id',
        'status',
        'problem_report',
        'intake_notes',
        'entry_datetime',
        'received_by',
        'exit_datetime',
        'exit_technician',
        'diagnosis',
        'work_performed',
        'final_condition',
        'exit_notes',
        'receipt_printed_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => LaboratoryEntryStatus::class,
            'entry_datetime' => 'datetime',
            'exit_datetime' => 'datetime',
            'receipt_printed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'laboratory_entry_equipment')
            ->using(LaboratoryEntryEquipment::class)
            ->withPivot(['id', 'condition_in', 'condition_out', 'observations'])
            ->orderBy('laboratory_entry_equipment.id');
    }

    public function entryEquipment(): HasMany
    {
        return $this->hasMany(LaboratoryEntryEquipment::class, 'laboratory_entry_id');
    }

    /**
     * Accesorios de todos los equipos del ingreso vía el puente
     * laboratory_entry_equipment (D011: items → fila de equipo → ingreso).
     */
    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(
            LaboratoryEntryItem::class,
            LaboratoryEntryEquipment::class,
            'laboratory_entry_id',
            'laboratory_entry_equipment_id',
        );
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(LaboratoryEntryStatusHistory::class, 'entry_id')->orderBy('created_at');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function exitTechnician(): BelongsTo
    {
        return $this->belongsTo(Specialist::class, 'exit_technician');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isClosed(): bool
    {
        return $this->status === LaboratoryEntryStatus::Closed;
    }

    public function isCancelled(): bool
    {
        return $this->status === LaboratoryEntryStatus::Cancelled;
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

        return $query->where('number', 'like', '%'.$term.'%');
    }
}
