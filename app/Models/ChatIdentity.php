<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mapeo de usuario externo de Google Chat a usuario/cliente interno (D083). */
class ChatIdentity extends Model
{
    use HasUlid;

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected $fillable = [
        'provider', 'external_user_id', 'user_id', 'client_id', 'display_name', 'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
