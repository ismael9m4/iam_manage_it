<?php

namespace App\Models;

use App\Enums\ChangeRisk;
use App\Enums\ChangeStatus;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChangeRequest extends Model
{
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid', 'number', 'ticket_id', 'request_id', 'client_id', 'site_id', 'equipment_id',
        'title', 'description', 'risk', 'status', 'requested_by', 'approved_by',
        'approved_at', 'implemented_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'risk' => ChangeRisk::class,
            'status' => ChangeStatus::class,
            'approved_at' => 'datetime',
            'implemented_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'request_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
