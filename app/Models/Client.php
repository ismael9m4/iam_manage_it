<?php

namespace App\Models;

use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Enums\FinancialStatus;
use App\Models\Concerns\HasUlid;
use App\Services\AffiliationService;
use App\Services\DocumentNormalizer;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, HasUlid, SoftDeletes;

    protected static function booted(): void
    {
        // D08 (F9-C): cualquier cambio de dni/cuit sincroniza las afiliaciones del
        // cliente (número = documento vigente). Idempotente: no-op si no cambió.
        static::updated(function (Client $client) {
            app(AffiliationService::class)->syncClientDocuments($client);
        });
    }

    protected $fillable = [
        'ulid',
        'type',
        'first_name',
        'last_name',
        'birthdate',
        'company_name',
        'trade_name',
        'dni',
        'cuit',
        'email',
        'phone',
        'mobile',
        'address_street',
        'address_city',
        'address_province',
        'address_postal_code',
        'address_country',
        'status',
        'financial_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'type' => ClientType::class,
            'status' => ClientStatus::class,
            'financial_status' => FinancialStatus::class,
        ];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class);
    }

    public function affiliations(): HasMany
    {
        return $this->hasMany(Affiliation::class);
    }

    public function financialMovements(): HasMany
    {
        return $this->hasMany(FinancialMovement::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function financialStateHistories(): HasMany
    {
        return $this->hasMany(FinancialStateHistory::class);
    }

    public function isCompany(): bool
    {
        return $this->type === ClientType::Company;
    }

    public function displayName(): string
    {
        if ($this->type === ClientType::Company) {
            return $this->company_name ?: (string) $this->trade_name;
        }

        return trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
    }

    /**
     * Búsqueda sobre campos visibles del cliente (listados).
     * Usa LIKE (btree); evita cargar toda la tabla (paginación en el controlador).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.$term.'%';
        $digits = DocumentNormalizer::digits($term);
        $digitLike = $digits !== null && strlen($digits) >= 4 ? '%'.$digits.'%' : null;

        return $query->where(function (Builder $q) use ($like, $digitLike) {
            $q->where('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('company_name', 'like', $like)
                ->orWhere('trade_name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('dni', 'like', $like)
                ->orWhere('cuit', 'like', $like)
                ->when($digitLike, function (Builder $q) use ($digitLike) {
                    $q->orWhere('dni', 'like', $digitLike)
                        ->orWhere('cuit', 'like', $digitLike);
                });
        });
    }

    public function scopeByType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('type', $type) : $query;
    }

    /**
     * D03: el DNI se almacena normalizado (solo dígitos) sin importar cómo se escriba.
     */
    public function setDniAttribute(?string $value): void
    {
        $this->attributes['dni'] = DocumentNormalizer::normalizeDni($value);
    }

    /**
     * D04: el CUIT se almacena normalizado (solo dígitos) sin importar cómo se escriba.
     */
    public function setCuitAttribute(?string $value): void
    {
        $this->attributes['cuit'] = DocumentNormalizer::normalizeCuit($value);
    }
}
