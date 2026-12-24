<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'ulid',
        'name',
        'trade_name',
        'tax_id',
        'logo_path',
        'address_street',
        'address_city',
        'address_province',
        'address_postal_code',
        'address_country',
        'phone',
        'email',
        'website',
        'legal_text_invoice',
        'legal_text_budget',
        'legal_text_warranty',
        'qr_public_contact',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
