<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto congelada de un activo dentro de un inventario inicial (append-only, D093). */
class InventoryBaselineEquipment extends Model
{
    use AppendOnly;

    protected $fillable = ['baseline_id', 'equipment_id', 'snapshot'];

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

    public function baseline(): BelongsTo
    {
        return $this->belongsTo(InventoryBaseline::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
