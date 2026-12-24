<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid', 'number', 'ticket_id', 'client_id', 'site_id', 'type', 'description',
        'status', 'requested_by', 'approved_by', 'approved_at', 'implemented_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'type' => RequestType::class,
            'approved_at' => 'datetime',
            'implemented_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(ChangeRequest::class, 'request_id');
    }
}
