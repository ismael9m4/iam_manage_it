<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Roles con acceso total a agenda y servicios: sin ownership, ven y editan
     * todos los servicios (auditoría #10).
     */
    private const FULL_ACCESS_ROLES = ['super_admin', 'admin', 'manager'];

    protected $fillable = [
        'ulid',
        'organization_id',
        'name',
        'email',
        'password',
        'phone',
        'avatar_path',
        'active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * Roles y permisos memoizados por instancia (una consulta por petición en vez de
     * una por cada @can/hasPermissionTo; evita N+1 en listados). La instancia del
     * usuario autenticado vive lo que dura la petición; flushAuthorizationCache()
     * la invalida si se cambian roles/permisos en caliente.
     *
     * @var array<int, string>|null
     */
    private ?array $roleNamesCache = null;

    /** @var array<int, string>|null */
    private ?array $permissionNamesCache = null;

    private ?bool $isTechnicianCache = null;

    /** @return array<int, string> */
    public function roleNames(): array
    {
        return $this->roleNamesCache ??= $this->roles()->pluck('name')->all();
    }

    /** @return array<int, string> */
    public function permissionNames(): array
    {
        return $this->permissionNamesCache ??= Permission::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $this->roles()->select('roles.id')))
            ->pluck('name')
            ->all();
    }

    public function flushAuthorizationCache(): void
    {
        $this->roleNamesCache = null;
        $this->permissionNamesCache = null;
        $this->isTechnicianCache = null;
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleNames(), true);
    }

    public function specialists(): HasMany
    {
        return $this->hasMany(Specialist::class, 'user_id');
    }

    public function hasPermissionTo(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    public function hasAnyRole(array $roles): bool
    {
        return array_intersect($roles, $this->roleNames()) !== [];
    }

    /**
     * ¿El usuario pertenece a un rol de acceso total (super_admin/admin/manager)?
     */
    public function hasFullAccessRole(): bool
    {
        return $this->hasAnyRole(self::FULL_ACCESS_ROLES);
    }

    /**
     * Alcance GLOBAL de Mi Agenda (auditoría #10): super_admin/admin/manager ven
     * TODOS los servicios de la agenda, sin filtrar por usuario. Equivale al
     * alcance global de appointments.manage (D053) más el rol de acceso total.
     */
    public function hasFullAgendaAccess(): bool
    {
        return $this->hasPermissionTo('appointments.manage') || $this->hasFullAccessRole();
    }

    /**
     * Técnico: rol `technician` o usuario vinculado a un especialista
     * (specialists.user_id). Un rol de acceso total NUNCA se trata como técnico.
     *
     * Ownership (D019): un técnico sólo ve/edita servicios con asignación vigente
     * a uno de sus especialistas.
     */
    public function isTechnician(): bool
    {
        if ($this->hasFullAccessRole()) {
            return false;
        }

        return $this->isTechnicianCache ??= ($this->hasRole('technician') || $this->specialists()->exists());
    }
}
