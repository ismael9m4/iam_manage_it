<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentStatus;
use App\Models\Concerns\HasUlid;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Activo con identidad permanente (DOMAIN.md, D017/D020/D024).
 * internal_code (EQ-0000001) jamás cambia por cliente, ubicación, marca, modelo o estado.
 */
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory, HasUlid, SoftDeletes;

    protected $fillable = [
        'ulid',
        'internal_code',
        'equipment_type_id',
        'parent_id',
        'category',
        'brand',
        'model',
        'serial_number',
        'year',
        'acquired_at',
        'owner_client_id',
        'site_id',
        'current_affiliation_id',
        'location_description',
        'status',
        'condition',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'acquired_at' => 'date',
            'status' => EquipmentStatus::class,
            'condition' => EquipmentCondition::class,
        ];
    }

    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentType::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Nodos raíz de la red (F9-F): equipos sin padre.
     */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function ownerClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'owner_client_id');
    }

    public function currentAffiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class, 'current_affiliation_id');
    }

    /** Sede física del activo (Fase 10, D076). */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** Historial append-only de responsables (D079). */
    public function responsibilities(): HasMany
    {
        return $this->hasMany(EquipmentResponsibility::class)->orderBy('id');
    }

    public function currentResponsibility()
    {
        return $this->hasOne(EquipmentResponsibility::class)->whereNull('unassigned_at')->latest('id');
    }

    /** Activo con responsable vigente (cobertura de inventario, D077). */
    public function scopeWithCurrentResponsible(Builder $query): Builder
    {
        return $query->whereHas('responsibilities', fn (Builder $q) => $q->whereNull('unassigned_at'));
    }

    /** Detecciones de inventario vinculadas a este activo (append-only, D092). */
    public function detections(): HasMany
    {
        return $this->hasMany(InventoryDetection::class);
    }

    /** Activo identificado: al menos una detección de inventario lo vincula (D077). */
    public function scopeIdentified(Builder $query): Builder
    {
        return $query->whereHas('detections');
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(EquipmentAttributeValue::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(EquipmentHistory::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(EquipmentSnapshot::class);
    }

    public function qrIdentity(): HasOne
    {
        return $this->hasOne(QrIdentity::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_equipment')
            ->using(ServiceEquipment::class)
            ->withTimestamps();
    }

    public function isTerminal(): bool
    {
        return $this->status?->isTerminal() ?? false;
    }

    /**
     * Búsqueda por código interno, serial, marca/modelo o propietario (listados paginados).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('internal_code', 'like', $like)
                ->orWhere('serial_number', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('model', 'like', $like);
        });
    }
}
