<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\AgendaVisibilityGrant;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\ServiceAssignment;
use App\Models\Specialist;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de Agenda (módulo Agenda, Fase 4).
 * - Detección de conflicto defensiva: un especialista/servicio no puede tener turnos con
 *   intervalo solapado. Pendiente #7/#8 (horarios/feriados/cancelación) no está decidido;
 *   se implementa solo protección técnica de solapamiento (reversible), sin reglas de negocio
 *   inventadas. Intervalo tratado como [starts_at, ends_at) (supuesto técnico, §6).
 * - Reprogramación = turno rescheduled + nuevo turno vinculado (trazabilidad #21).
 */
class AgendaService
{
    private const INTERVAL_EXCLUSIVE = true;

    /**
     * Registra un turno programado para un servicio (scheduled) con detección de conflicto.
     */
    public function schedule(int $serviceId, Carbon $startsAt, ?Carbon $endsAt, ?User $user): Appointment
    {
        $startsAt = $startsAt->copy();
        $endsAt = $endsAt?->copy();

        return DB::transaction(function () use ($serviceId, $startsAt, $endsAt, $user) {
            $this->assertNoConflict($serviceId, $startsAt, $endsAt);

            $appointment = Appointment::create([
                'service_id' => $serviceId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => AppointmentStatus::Scheduled->value,
                'created_by' => $user?->id,
            ]);

            AuditLogger::log('appointments.schedule', 'appointments', $appointment, null,
                ['service_id' => $serviceId, 'starts_at' => $startsAt, 'ends_at' => $endsAt],
                'Turno programado', request());

            return $appointment;
        });
    }

    /**
     * Reprogramar: marca el turno actual rescheduled y crea uno nuevo vinculado
     * (rescheduled_from_id). Trazabilidad #21. AUDIT.
     */
    public function reschedule(Appointment $appointment, Carbon $startsAt, ?Carbon $endsAt, ?User $user): Appointment
    {
        $startsAt = $startsAt->copy();
        $endsAt = $endsAt?->copy();

        return DB::transaction(function () use ($appointment, $startsAt, $endsAt, $user) {
            if (! $appointment->isActive()) {
                throw new \LogicException('Solo un turno programado puede reprogramarse.');
            }

            $this->assertNoConflict($appointment->service_id, $startsAt, $endsAt, $appointment->id);

            $appointment->status = AppointmentStatus::Rescheduled->value;
            $appointment->save();

            $new = Appointment::create([
                'service_id' => $appointment->service_id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => AppointmentStatus::Scheduled->value,
                'rescheduled_from_id' => $appointment->id,
                'created_by' => $user?->id,
            ]);

            AuditLogger::log('appointments.reschedule', 'appointments', $appointment,
                ['status' => AppointmentStatus::Scheduled->value, 'starts_at' => $appointment->starts_at],
                ['status' => AppointmentStatus::Rescheduled->value, 'rescheduled_from_id' => $appointment->id],
                'Reprogramación de turno', request());

            return $new;
        });
    }

    /**
     * Cancelar un turno programado (appointments.update, AUDIT).
     */
    public function cancel(Appointment $appointment, ?string $reason, ?User $user): Appointment
    {
        return DB::transaction(function () use ($appointment, $reason) {
            if (! $appointment->isActive()) {
                throw new \LogicException('Solo un turno programado puede cancelarse.');
            }

            $appointment->status = AppointmentStatus::Cancelled->value;
            $appointment->save();

            AuditLogger::log('appointments.cancel', 'appointments', $appointment,
                ['status' => AppointmentStatus::Scheduled->value], ['status' => AppointmentStatus::Cancelled->value],
                $reason ?: 'Cancelación de turno', request());

            return $appointment;
        });
    }

    /**
     * Marcar turno como realizado (done).
     */
    public function done(Appointment $appointment, ?User $user): Appointment
    {
        return DB::transaction(function () use ($appointment) {
            if (! $appointment->isActive()) {
                throw new \LogicException('Solo un turno programado puede marcarse realizado.');
            }

            $appointment->status = AppointmentStatus::Done->value;
            $appointment->save();

            AuditLogger::log('appointments.done', 'appointments', $appointment,
                ['status' => AppointmentStatus::Scheduled->value], ['status' => AppointmentStatus::Done->value],
                'Turno realizado', request());

            return $appointment;
        });
    }

    /**
     * Verifica que no exista solapamiento para el servicio (y, si tiene especialista
     * vigente, para el resto de sus servicios programados). Bloqueo pesimista FOR UPDATE
     * (ignorado en SQLite, efectivo en PostgreSQL para contención defensiva).
     */
    protected function assertNoConflict(int $serviceId, Carbon $startsAt, ?Carbon $endsAt, ?int $excludeId = null): void
    {
        $endsAt ??= $startsAt->copy()->addHour();

        $service = Service::with('currentAssignment')->findOrFail($serviceId);
        $specialistId = $service->currentAssignment?->specialist_id;

        $overlap = Appointment::query()
            ->where('status', AppointmentStatus::Scheduled->value)
            ->where(fn ($q) => $q->where('service_id', $serviceId)
                ->when($specialistId, fn ($q) => $q->orWhereIn('service_id', $this->serviceIdsForSpecialist($specialistId))))
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->where('starts_at', '<', $endsAt)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $startsAt))
            ->lockForUpdate();

        if ($overlap->exists()) {
            throw new \LogicException('Conflicto de agenda: el especialista o el servicio ya tiene un turno en ese horario.');
        }
    }

    /**
     * Servicios donde un especialista es el asignado VIGENTE (D019) y no está finalizado/cancelado.
     *
     * @return array<int, int>
     */
    protected function serviceIdsForSpecialist(int $specialistId): array
    {
        return ServiceAssignment::query()
            ->where('specialist_id', $specialistId)
            ->whereNull('unassigned_at')
            ->whereHas('service', fn ($q) => $q->whereNotIn('status', ['finished', 'cancelled']))
            ->pluck('service_id')
            ->all();
    }

    // ------------------------------------------------------------------
    // F9-E — Visibilidad de agenda (PHASE-9-DESIGN-REVIEW §9).
    // Ownership: una agenda pertenece al usuario que es especialista vigente
    // (D019) del servicio; para el resto de usuarios, al usuario que creó el
    // turno (created_by). La delegación es SIEMPRE explícita vía
    // agenda_visibility_grants.
    // Auditoría #10: el TÉCNICO (rol technician o usuario con especialista
    // vinculado) sólo ve los servicios asignados a él — nunca servicios sin
    // técnico ni de otro técnico — aunque los haya creado.
    // ------------------------------------------------------------------

    /**
     * IDs de especialistas vinculados al usuario (specialists.user_id 0..1).
     *
     * @return array<int, int>
     */
    public function specialistIdsForUser(int $userId): array
    {
        return Specialist::query()->where('user_id', $userId)->pluck('id')->all();
    }

    /**
     * IDs de los usuarios que delegaron su agenda al usuario dado (grants).
     *
     * @return array<int, int>
     */
    public function grantorIdsFor(User $user): array
    {
        return AgendaVisibilityGrant::query()
            ->where('grantee_user_id', $user->id)
            ->pluck('grantor_user_id')
            ->all();
    }

    /**
     * Query de turnos visibles para el usuario ("Mi Agenda", auditoría #10):
     * - super_admin/admin/manager (alcance global): TODOS los servicios de la
     *   agenda, sin filtrar por usuario.
     * - técnico (rol technician o usuario con especialista vinculado): SOLO los
     *   servicios con asignación vigente (D019) a uno de sus especialistas. Ni
     *   servicios sin técnico ni servicios de otro técnico (tampoco los turnos que
     *   él mismo haya creado sobre ellos).
     * - resto: sus creaciones + agendas delegadas explícitas (agenda_visibility_grants).
     */
    public function visibleQuery(User $user): Builder
    {
        if ($user->hasFullAgendaAccess()) {
            return Appointment::query();
        }

        if ($user->isTechnician()) {
            $ownSpecialistIds = $this->specialistIdsForUser($user->id);

            return Appointment::query()->whereHas(
                'service.currentAssignment',
                fn (Builder $sq) => $sq->whereIn('specialist_id', $ownSpecialistIds)
            );
        }

        return Appointment::query()->where(function (Builder $q) use ($user) {
            $q->where('created_by', $user->id);

            foreach ($this->grantorIdsFor($user) as $grantorId) {
                $grantorSpecialistIds = $this->specialistIdsForUser($grantorId);
                $q->orWhere(function (Builder $g) use ($grantorId, $grantorSpecialistIds) {
                    $g->where('created_by', $grantorId);
                    if ($grantorSpecialistIds !== []) {
                        $g->orWhereHas('service.currentAssignment', fn (Builder $sg) => $sg->whereIn('specialist_id', $grantorSpecialistIds));
                    }
                });
            }
        });
    }

    /**
     * ¿El usuario puede ver ESTE turno? (escudo anti-IDOR, se usa también en el Policy).
     */
    public function canSee(User $user, Appointment $appointment): bool
    {
        return $this->visibleQuery($user)->whereKey($appointment->id)->exists();
    }

    /**
     * Query del LISTADO de la Agenda: sobre los turnos visibles para el usuario
     * (visibleQuery: ownership por rol/técnico/delegación) se muestra SÓLO lo
     * programado (AppointmentStatus::Scheduled). Realizado/Cancelado/Reprogramado
     * son estados del ciclo de vida del turno y no forman parte del listado operativo.
     *
     * Filtro de rango de fechas sobre la fecha de agendamiento real (starts_at):
     * ambos extremos opcionales e inclusivos.
     */
    public function agendaQuery(User $user, ?string $from = null, ?string $to = null): Builder
    {
        return $this->visibleQuery($user)
            ->where('status', AppointmentStatus::Scheduled->value)
            ->when($from, fn (Builder $q, $date) => $q->whereDate('starts_at', '>=', $date))
            ->when($to, fn (Builder $q, $date) => $q->whereDate('starts_at', '<=', $date));
    }

    /**
     * Delegaciones en las que el usuario figura (como dueño o como delegado).
     */
    public function grantsFor(User $user): Collection
    {
        return AgendaVisibilityGrant::query()
            ->with(['grantor', 'grantee', 'creator'])
            ->where('grantor_user_id', $user->id)
            ->orWhere('grantee_user_id', $user->id)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Agenda delegada A UN usuario (grants donde es grantee). Filtro en agenda propia.
     */
    public function delegatedAgendasFor(User $user): Collection
    {
        return AgendaVisibilityGrant::query()
            ->with('grantor')
            ->where('grantee_user_id', $user->id)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Todas las delegaciones (solo appointments.manage). Gestión y auditoría.
     */
    public function allGrants(): Collection
    {
        return AgendaVisibilityGrant::query()
            ->with(['grantor', 'grantee', 'creator'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Otorga visibilidad de la agenda del grantor al grantee (appointments.manage). AUDIT.
     */
    public function grantAgenda(User $grantor, User $grantee, ?User $acting): AgendaVisibilityGrant
    {
        if ($grantor->id === $grantee->id) {
            throw new \LogicException('No se puede delegar una agenda a su mismo dueño.');
        }

        return DB::transaction(function () use ($grantor, $grantee, $acting) {
            $existing = AgendaVisibilityGrant::query()
                ->where('grantor_user_id', $grantor->id)
                ->where('grantee_user_id', $grantee->id)
                ->first();

            if ($existing) {
                return $existing;
            }

            $grant = AgendaVisibilityGrant::create([
                'grantor_user_id' => $grantor->id,
                'grantee_user_id' => $grantee->id,
                'created_by' => $acting?->id ?? $grantor->id,
            ]);

            AuditLogger::log('agenda.granted', 'appointments', $grant, null,
                ['grantor_user_id' => $grantor->id, 'grantee_user_id' => $grantee->id, 'created_by' => $grant->created_by],
                'Delegación de agenda otorgada', request());

            return $grant;
        });
    }

    /**
     * Revoca una delegación existente (appointments.manage). AUDIT.
     */
    public function revokeGrant(AgendaVisibilityGrant $grant, ?User $acting = null): void
    {
        DB::transaction(function () use ($grant) {
            AuditLogger::log('agenda.revoked', 'appointments', $grant,
                ['grantor_user_id' => $grant->grantor_user_id, 'grantee_user_id' => $grant->grantee_user_id],
                null, 'Delegación de agenda revocada', request());

            $grant->delete();
        });
    }
}
