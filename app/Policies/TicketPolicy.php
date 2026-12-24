<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** RBAC del módulo Tickets (convención tickets.{action}). */
class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('tickets.view');
    }

    public function view(User $user, Ticket $ticket): Response|bool
    {
        return $this->scoped($user, $ticket, 'tickets.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('tickets.create');
    }

    public function update(User $user, Ticket $ticket): Response|bool
    {
        return $this->scoped($user, $ticket, 'tickets.update');
    }

    public function delete(User $user, Ticket $ticket): Response|bool
    {
        return $this->scoped($user, $ticket, 'tickets.delete');
    }

    public function assign(User $user, Ticket $ticket): Response|bool
    {
        return $this->scoped($user, $ticket, 'tickets.assign');
    }

    public function close(User $user, Ticket $ticket): Response|bool
    {
        return $this->scoped($user, $ticket, 'tickets.close');
    }

    public function cancel(User $user, Ticket $ticket): Response|bool
    {
        return $this->scoped($user, $ticket, 'tickets.cancel');
    }

    public function comment(User $user, Ticket $ticket): Response|bool
    {
        return $this->update($user, $ticket);
    }

    /**
     * Sin permiso => 403. Con permiso pero fuera de alcance => 404 (anti-IDOR, D095):
     * no se revela la existencia de tickets ajenos.
     */
    protected function scoped(User $user, Ticket $ticket, string $permission): Response|bool
    {
        if (! $user->hasPermissionTo($permission)) {
            return false;
        }

        return $this->allowedFor($user, $ticket) ? true : Response::denyAsNotFound();
    }

    /** El técnico sólo ve/gestiona los tickets con asignación vigente a su persona. */
    protected function allowedFor(User $user, Ticket $ticket): bool
    {
        if (! $user->isTechnician()) {
            return true;
        }

        return TicketAssignment::query()
            ->where('ticket_id', $ticket->id)
            ->whereNull('unassigned_at')
            ->where('user_id', $user->id)
            ->exists();
    }
}
