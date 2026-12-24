<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F9-E: delegación de visibilidad de agenda (PHASE-9-DESIGN-REVIEW §9).
 * grantor_user_id comparte SU agenda (turnos donde es especialista vigente por D019
 * o que creó) con grantee_user_id. created_by = quien otorgó (auditoría).
 * Sin este registro nadie accede a una agenda ajena aunque tenga appointments.view.
 */
class AgendaVisibilityGrant extends Model
{
    use HasFactory;

    protected $fillable = [
        'grantor_user_id',
        'grantee_user_id',
        'created_by',
    ];

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grantor_user_id');
    }

    public function grantee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grantee_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
