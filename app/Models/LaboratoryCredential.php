<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Credencial perteneciente al EQUIPO (no al ingreso, D011). Cifrada en reposo con cast
 * Laravel `encrypted` (SECURITY.md §Credenciales de equipos). NUNCA se expone en listados,
 * logs, QR, exportaciones ni API pública; la revelación exige permisos y audita.
 */
class LaboratoryCredential extends Model
{
    use HasFactory;

    protected $table = 'laboratory_credentials';

    protected $fillable = [
        'equipment_id',
        'label',
        'username_encrypted',
        'secret_encrypted',
        'notes_encrypted',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            // CIFRADO en reposo (Laravel encrypted cast).
            'username_encrypted' => 'encrypted',
            'secret_encrypted' => 'encrypted',
            'notes_encrypted' => 'encrypted',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
