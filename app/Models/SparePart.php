<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Repuesto del catálogo simple (stock básico SIN movimientos V1, #28, DECISIONS P19).
 */
class SparePart extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'category',
        'compatible_brand',
        'cost',
        'price',
        'stock',
        'min_stock',
        'supplier_id',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'cost' => 'decimal:2',
            'price' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function budgetItems(): HasMany
    {
        return $this->hasMany(BudgetItem::class, 'spare_part_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        return $category ? $query->where('category', $category) : $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('code', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('compatible_brand', 'like', $like)
                ->orWhere('category', 'like', $like);
        });
    }
}
