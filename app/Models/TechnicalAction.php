<?php

namespace App\Models;

use App\Enums\TechnicalActionCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Acción técnica estandarizada del catálogo (#97, DATABASE.md).
 */
class TechnicalAction extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'name',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'category' => TechnicalActionCategory::class,
            'active' => 'boolean',
        ];
    }

    public function serviceActions(): HasMany
    {
        return $this->hasMany(ServiceAction::class);
    }
}
