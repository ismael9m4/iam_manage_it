<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Acción realizada en un servicio (catálogo o personalizada).
 * CHECK: technical_action_id IS NOT NULL OR custom_label IS NOT NULL (DATABASE.md).
 */
class ServiceAction extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'service_id',
        'technical_action_id',
        'custom_label',
        'notes',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function technicalAction(): BelongsTo
    {
        return $this->belongsTo(TechnicalAction::class);
    }
}
