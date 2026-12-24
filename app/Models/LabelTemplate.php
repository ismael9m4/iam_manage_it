<?php

namespace App\Models;

use App\Enums\LabelKind;
use App\Models\Concerns\HasUlid;
use Database\Factories\LabelTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plantilla de etiqueta/sticker (#53, DATABASE.md §275):
 * kind + layout_config (campos visibles) + active.
 */
class LabelTemplate extends Model
{
    /** @use HasFactory<LabelTemplateFactory> */
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'name',
        'kind',
        'layout_config',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'json',
            'active' => 'boolean',
        ];
    }

    public function kindLabel(): string
    {
        return LabelKind::from($this->kind)?->label() ?? $this->kind;
    }

    public function generations(): HasMany
    {
        return $this->hasMany(LabelGeneration::class, 'template_id');
    }
}
