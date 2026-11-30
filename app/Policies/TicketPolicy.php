<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;

/**
 * Server-side authorization for every ticket operation (the UI merely mirrors these rules).
 * Deactivated users are denied everything.
 */
class TicketPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null; // list is also scoped with Ticket::visibleTo()
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if (! $user->tenant_id || $ticket->tenant_id !== $user->tenant_id || ! $ticket->reporter()->where('tenant_id', $user->tenant_id)->exists()) {
            return false;
        }

        return $user->isAdmin()
            || ($user->isEmployee() && $ticket->user_id === $user->id)
            || ($user->isTechnician() && $ticket->assigned_to_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->tenant_id !== null && $user->isEmployee();
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->tenant_id !== null && $ticket->tenant_id === $user->tenant_id && $user->isAdmin() && $ticket->status !== TicketStatus::CLOSED && $ticket->status !== TicketStatus::RESOLVED;
    }

    public function updatePriority(User $user, Ticket $ticket): bool
    {
        return $user->tenant_id !== null && $ticket->tenant_id === $user->tenant_id && $user->isAdmin();
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== TicketStatus::CLOSED;
    }

    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() && $this->comment($user, $ticket);
    }

    public function viewInternal(User $user, Ticket $ticket): bool
    {
        return $user->tenant_id !== null && $ticket->tenant_id === $user->tenant_id && ($user->isAdmin() || ($user->isTechnician() && $ticket->assigned_to_id === $user->id));
    }

    public function upload(User $user, Ticket $ticket): bool
    {
        return $this->comment($user, $ticket);
    }

    public function startWork(User $user, Ticket $ticket): bool
    {
        return $user->tenant_id !== null && $ticket->tenant_id === $user->tenant_id && $user->isTechnician() && $ticket->assigned_to_id === $user->id && in_array($ticket->status, [TicketStatus::ASSIGNED, TicketStatus::REOPENED], true);
    }

    public function resolve(User $user, Ticket $ticket): bool
    {
        return $user->tenant_id !== null && $ticket->tenant_id === $user->tenant_id && $user->isTechnician() && $ticket->assigned_to_id === $user->id && $ticket->status === TicketStatus::IN_PROGRESS;
    }

    public function confirm(User $user, Ticket $ticket): bool
    {
        return $user->tenant_id !== null && $ticket->tenant_id === $user->tenant_id && $ticket->status === TicketStatus::RESOLVED
            && (($user->isEmployee() && $ticket->user_id === $user->id) || $user->isAdmin());
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        return $user->tenant_id !== null && $ticket->tenant_id === $user->tenant_id && in_array($ticket->status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true)
            && (($user->isEmployee() && $ticket->user_id === $user->id) || $user->isAdmin());
    }

    public function downloadAttachment(User $user, Ticket $ticket, TicketAttachment $attachment): bool
    {
        if ($attachment->ticket_id !== $ticket->id || ! $this->view($user, $ticket)) {
            return false;
        }

        return ! $attachment->is_internal || $this->viewInternal($user, $ticket);
    }
}
