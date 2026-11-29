<?php

namespace App\Http\Requests\Ticket;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Shared by ticket-action FormRequests that must authorize a fresh actor before validating input.
 *
 * Laravel runs FormRequest::authorize() BEFORE validating the input. Delegating to TicketPolicy there means a
 * caller without authority receives 403 and never sees a validation error (no information leak, same order as
 * TicketWorkflowService: authorization first, then input validation).
 *
 * - The ticket is the route-model-bound `{ticket}` parameter (a missing ticket is already a 404 before this runs).
 * - The actor is re-read from the database: it must exist and be active, and the CURRENT role/identity is what the
 *   policy sees, so an object that went stale (deactivated, demoted) cannot keep old privileges.
 * - No rule lives here: TicketPolicy stays the single source of truth.
 */
trait AuthorizesTicketAction
{
    protected function allowedOnRouteTicket(string $ability): bool
    {
        $ticket = $this->route('ticket');
        $sessionUser = $this->user();

        if (! $ticket instanceof Ticket || ! $sessionUser) {
            return false;
        }

        $actor = User::query()->find($sessionUser->getKey());
        if (! $actor || ! $actor->is_active) {
            return false;
        }

        return Gate::forUser($actor)->allows($ability, $ticket);
    }
}
