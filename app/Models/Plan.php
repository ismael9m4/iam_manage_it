<?php

namespace App\Models;

use App\Models\Concerns\HasUlid;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'name',
        'description',
        'monthly_price',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanItem::class);
    }

    public function affiliations(): HasMany
    {
        return $this->hasMany(Affiliation::class);
    }

    /**
     * Defensa en profundidad (POST-F9 #2): un plan con afiliaciones (que arrastran movimientos
     * financieros) jamás se borra, aunque un camino de escritura esquive el controlador.
     * La guardia de la UI vive en PlanController::destroy.
     */
    protected static function booted(): void
    {
        static::deleting(function (Plan $plan) {
            if ($plan->affiliations()->exists()) {
                throw new \LogicException('No se puede eliminar un plan con afiliaciones asociadas.');
            }
        });
    }
}
