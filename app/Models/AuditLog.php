<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * APPEND-ONLY: This model does not allow updates or deletes.
 * Use AuditLog::create() only.
 */
class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'actor_type',
        'action',
        'module',
        'subject_type',
        'subject_id',
        'values_before',
        'values_after',
        'reason',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'values_before' => 'json',
            'values_after' => 'json',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject()
    {
        if (! $this->subject_type || ! $this->subject_id) {
            return null;
        }

        return $this->subject_type::find($this->subject_id);
    }

    /**
     * Prevent updates on audit logs (append-only).
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('Audit logs are append-only and cannot be updated.');
    }

    /**
     * Prevent deletes on audit logs (append-only).
     */
    public function delete(): bool
    {
        throw new \LogicException('Audit logs are append-only and cannot be deleted.');
    }

    /**
     * Prevent force deletes on audit logs (append-only).
     */
    public function forceDelete(): bool
    {
        throw new \LogicException('Audit logs are append-only and cannot be force deleted.');
    }
}
