<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Programación temporal de un servicio (DOMAIN.md, Agenda).
 * La reasignación de especialista vive en service_assignments (D019), no aquí.
 * Reprogramar = turno rescheduled + nuevo turno vinculado (rescheduled_from_id, #21).
 */
class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'starts_at',
        'ends_at',
        'status',
        'rescheduled_from_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => AppointmentStatus::class,
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isActive(): bool
    {
        return $this->status === AppointmentStatus::Scheduled;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', AppointmentStatus::Scheduled->value);
    }
}
