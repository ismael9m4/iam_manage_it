<?php

namespace App\Models;

use App\Enums\AffiliationStatus;
use App\Enums\BillingFrequency;
use App\Enums\ChargingMode;
use App\Models\Concerns\HasUlid;
use Database\Factories\AffiliationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Affiliation extends Model
{
    /** @use HasFactory<AffiliationFactory> */
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'client_id',
        'plan_id',
        'start_date',
        'end_date',
        'status',
        'monthly_amount',
        'billing_frequency',
        'charging_mode',
        'billing_day',
        'early_payment_discount_pct',
        'late_surcharge_pct',
        'document_type', // dni|cuit (D01/D05, F9-C)
        'affiliation_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => AffiliationStatus::class,
            'monthly_amount' => 'decimal:2',
            'billing_frequency' => BillingFrequency::class,
            'charging_mode' => ChargingMode::class,
            'billing_day' => 'integer',
            'early_payment_discount_pct' => 'decimal:2',
            'late_surcharge_pct' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(AffiliationStatusHistory::class)->orderBy('created_at');
    }

    public function financialMovements(): HasMany
    {
        return $this->hasMany(FinancialMovement::class);
    }
}
