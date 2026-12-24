<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Método de pago (D025): active/inactive, nunca se borra si tiene pagos históricos.
 * `extra_fields_schema` es un JSONB declarativo de campos extra por método.
 */
class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'active',
        'extra_fields_schema',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'extra_fields_schema' => 'json',
        ];
    }
}
