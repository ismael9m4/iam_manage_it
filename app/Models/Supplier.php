<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Proveedor de repuestos (catálogo simple, módulo SpareParts, #28).
 */
class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'tax_id',
        'contact',
        'phone',
        'email',
        'notes',
    ];

    public function spareParts(): HasMany
    {
        return $this->hasMany(SparePart::class);
    }
}
