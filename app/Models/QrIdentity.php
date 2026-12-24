<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Identidad QR persistente 1—1 con el equipo (D007/D017).
 * public_token opaco (base64url, 32 bytes). La identidad del equipo NUNCA cambia;
 * solo se rota/revoca el token (acción administrativa auditable).
 */
class QrIdentity extends Model
{
    use HasFactory;

    public const TOKEN_LENGTH = 43;

    public const PUBLIC_BYTES = 32;

    public $timestamps = false;

    protected $fillable = [
        'equipment_id',
        'public_token',
        'url_path',
        'previous_token',
        'rotated_at',
        'revoked_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'rotated_at' => 'datetime',
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * URL público de identificación del equipo: /e/{token}.
     * El QR solo identifica; la autorización depende de RBAC/Policies (requerimiento §8).
     */
    public function publicUrl(): string
    {
        return url($this->url_path);
    }
}
