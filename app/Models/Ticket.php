<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ticket de mesa de ayuda (Fase 10). El responsable vigente se resuelve desde
 * ticket_assignments (append-only), nunca desde una columna duplicada.
 */
class Ticket extends Model
{
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid', 'number', 'client_id', 'equipment_id', 'site_id', 'case_id', 'service_id',
        'subject', 'description', 'priority', 'status', 'source', 'due_at', 'sla_due_at',
        'closed_at', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'due_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'closed_at' => 'datetime',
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

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function technicalCase(): BelongsTo
    {
        return $this->belongsTo(TechnicalCase::class, 'case_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class)->orderBy('id');
    }

    public function currentAssignment()
    {
        return $this->hasOne(TicketAssignment::class)->whereNull('unassigned_at')->latest('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->orderBy('id');
    }

    /** Casos que agrupan este ticket (case_tickets, D097). */
    public function cases(): BelongsToMany
    {
        return $this->belongsToMany(TechnicalCase::class, 'case_tickets', 'ticket_id', 'case_id')->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
