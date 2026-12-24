<?php

namespace App\Models;

use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Orden/intervención técnica (OS-000001, D017). Afecta uno o varios equipos vía
 * service_equipment. El especialista vigente se resuelve desde service_assignments (D019),
 * nunca desde una columna duplicada. (DOMAIN.md)
 */
class Service extends Model
{
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'number',
        'client_id',
        'affiliation_id',
        'site_id',
        'service_type',
        'priority',
        'status',
        'requested_at',
        'scheduled_date',
        'scheduled_time',
        'problem_description',
        'diagnosis',
        'work_performed',
        'time_spent_minutes',
        'finished_at',
        'remote_tool',
        'remote_id',
        'remote_duration_minutes',
        'visit_address',
        'summary_for_history',
        'final_condition',
        'observations',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'priority' => ServicePriority::class,
            'status' => ServiceStatus::class,
            'requested_at' => 'datetime',
            'scheduled_date' => 'date',
            'scheduled_time' => 'datetime:H:i',
            'finished_at' => 'datetime',
            'time_spent_minutes' => 'integer',
            'remote_duration_minutes' => 'integer',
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

    /** Sede física del servicio (Fase 10). Compatible con visit_address. */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'service_equipment')
            ->using(ServiceEquipment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ServiceAssignment::class)->orderBy('assigned_at');
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(ServiceAssignment::class)->whereNull('unassigned_at');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ServiceEvent::class)->orderBy('created_at');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ServiceAction::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderBy('starts_at');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isFinished(): bool
    {
        return $this->status === ServiceStatus::Finished;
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
