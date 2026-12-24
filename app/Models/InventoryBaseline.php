<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Inventario inicial / snapshot mensual idempotente (D080). */
class InventoryBaseline extends Model
{
    use HasFactory;

    protected $fillable = ['month', 'site_key', 'site_id', 'summary', 'created_by'];

    protected function casts(): array
    {
        return ['summary' => 'array'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryBaselineEquipment::class, 'baseline_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
