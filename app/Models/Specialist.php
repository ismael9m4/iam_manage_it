<?php

namespace App\Models;

use App\Enums\SpecialistProfessionalType;
use App\Models\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Profesional/técnico del módulo Specialists (DOMAIN.md).
 * user_id opcional 0..1 -> usuario del sistema (vínculo opcional).
 */
class Specialist extends Model
{
    use HasFactory, HasUlid;

    protected $fillable = [
        'ulid',
        'first_name',
        'last_name',
        'dni',
        'email',
        'phone',
        'mobile',
        'address',
        'specialty',
        'professional_type',
        'has_mobility',
        'status',
        'user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'professional_type' => SpecialistProfessionalType::class,
            'has_mobility' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ServiceAssignment::class);
    }

    public function displayName(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
    }

    /**
     * Especialistas activos (para selección de asignación).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('dni', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }
}
