<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Caso de seguimiento técnico. El módulo `cases` deja de ser scaffold en Fase 10.
 * El nombre de clase evita colisionar con la palabra reservada `case` de PHP.
 */
class TechnicalCase extends Model
{
    use HasFactory, HasUlid;

    protected $table = 'cases';

    protected $fillable = [
        'ulid', 'number', 'client_id', 'title', 'description', 'status', 'priority',
        'opened_by', 'opened_at', 'closed_at', 'resolution_summary',
    ];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'case_equipment', 'case_id', 'equipment_id')->withTimestamps();
    }

    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'case_tickets', 'case_id', 'ticket_id')->withTimestamps();
    }

    public function events(): HasMany
    {
        return $this->hasMany(CaseEvent::class, 'case_id')->orderBy('id');
    }
}
