<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketComment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * REAL HTTP requests (actingAs()->post()/postJson() through routes, middleware, FormRequest, controller, service).
 *
 * Proves that FormRequest::authorize() of ResolveTicketRequest, ReopenTicketRequest and CommentRequest delegates to
 * TicketPolicy BEFORE the input is validated: a caller without authority gets 403 (never a validation response),
 * while an authorized caller with bad input still gets the normal validation response.
 */
class HttpAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function wf(): TicketWorkflowService
    {
        return app(TicketWorkflowService::class);
    }

    private function path(Ticket $ticket, string $action): string
    {
        return "/tickets/{$ticket->id}/{$action}";
    }

    /** Row counts of everything an action may write. A denied or invalid request must not move any of them. */
    private function trace(): array
    {
        return [
            TicketComment::count(), TicketActivity::count(), AuditLog::count(), TicketStatusHistory::count(),
        ];
    }

    private function state(Ticket $ticket): array
    {
        $f = $ticket->fresh();

        return [$f->status, $f->assigned_to_id, (int) $f->reopen_count, $f->resolution_notes];
    }

    private function closedTicket(): array
    {
        [$ticket, $owner, $tech] = $this->resolvedTicket();
        $this->wf()->close($ticket, $owner);

        return [$ticket->fresh(), $owner, $tech];
    }

    /** Role changed in the database only: the in-memory object keeps the old role (stale). */
    private function demote(User $user, UserRole $to = UserRole::EMPLOYEE): User
    {
        User::query()->whereKey($user->id)->update(['role' => $to->value]);

        return $user;
    }

    /** Deactivated in the database only: the in-memory object still says active (stale). */
    private function deactivateBehindTheScenes(User $user): User
    {
        User::query()->whereKey($user->id)->update(['is_active' => false]);

        return $user;
    }

    /* =========================================================== 1. comments */

    public function test_employee_who_does_not_own_the_ticket_posting_an_empty_comment_gets_403(): void
    {
        [$ticket] = $this->assignedTicket();
        [$closed] = $this->closedTicket();
        $stranger = $this->employee();
        $trace = $this->trace();

        foreach ([$ticket, $closed] as $t) {
            foreach ([
                [],
                ['body' => ''],
                ['body' => '   '],
                ['body' => '', 'is_internal' => '1'],
                ['body' => str_repeat('x', 5001)], // would be a validation error (max:5000) for an authorized user
            ] as $payload) {
                $this->actingAs($stranger)->post($this->path($t, 'comments'), $payload)->assertForbidden();
            }
            $this->actingAs($stranger)->postJson($this->path($t, 'comments'), ['body' => ''])->assertForbidden();
        }

        $this->assertSame($trace, $this->trace(), 'nothing written');
    }

    public function test_technician_without_access_gets_403_for_empty_comments_and_internal_notes(): void
    {
        [$ticket] = $this->assignedTicket();
        $unassigned = $this->makeTicket();
        $outsider = $this->technician();
        $trace = $this->trace();

        foreach ([$ticket, $unassigned] as $t) {
            $this->actingAs($outsider)->post($this->path($t, 'comments'), ['body' => ''])->assertForbidden();
            $this->actingAs($outsider)->post($this->path($t, 'comments'), ['body' => '', 'is_internal' => '1'])->assertForbidden();
            $this->actingAs($outsider)->post($this->path($t, 'comments'), ['body' => 'valid text', 'is_internal' => '1'])->assertForbidden();
        }

        $this->assertSame($trace, $this->trace());
    }

    public function test_ticket_owner_posting_an_internal_note_gets_403_even_with_an_empty_body(): void
    {
        [$ticket, $owner] = $this->assignedTicket(); // internal notes follow TicketPolicy::addInternalNote (staff only)
        $trace = $this->trace();

        $this->actingAs($owner)->post($this->path($ticket, 'comments'), ['body' => '', 'is_internal' => '1'])->assertForbidden();
        $this->actingAs($owner)->post($this->path($ticket, 'comments'), ['body' => 'secret', 'is_internal' => 'true'])->assertForbidden();
        $this->actingAs($owner)->post($this->path($ticket, 'comments'), ['is_internal' => '1'])->assertForbidden();

        $this->assertSame($trace, $this->trace());
    }

    /* =========================================================== 2. resolve */

    public function test_employee_resolving_a_ticket_that_is_not_theirs_with_invalid_input_gets_403(): void
    {
        $owner = $this->employee();
        $stranger = $this->employee();
        $tech = $this->technician();
        $open = $this->makeTicket($owner);
        [$progress, $pOwner] = $this->assignedTicket($this->employee(), $tech);
        [$resolved] = $this->resolvedTicket();
        $tickets = [$open, $progress, $resolved];
        $before = array_map(fn ($t) => $this->state($t), $tickets);
        $trace = $this->trace();

        foreach ([$owner, $stranger, $pOwner] as $employee) {
            foreach ($tickets as $t) {
                foreach ([[], ['resolution_notes' => ''], ['resolution_notes' => 'short'], ['resolution_notes' => 'A perfectly valid resolution note.']] as $payload) {
                    $this->actingAs($employee)->post($this->path($t, 'resolve'), $payload)->assertForbidden();
                }
                $this->actingAs($employee)->postJson($this->path($t, 'resolve'), ['resolution_notes' => ''])->assertForbidden();
            }
        }

        $this->assertSame($before, array_map(fn ($t) => $this->state($t), $tickets));
        $this->assertSame($trace, $this->trace());
    }

    public function test_technician_who_is_not_the_assignee_gets_403_when_resolving(): void
    {
        [$mine, , $assignee] = $this->assignedTicket();
        $other = $this->technician();
        $unassigned = $this->makeTicket();
        $before = [$this->state($mine), $this->state($unassigned)];
        $trace = $this->trace();

        foreach ([['resolution_notes' => 'A perfectly valid resolution note.'], ['resolution_notes' => ''], ['resolution_notes' => 'short'], []] as $payload) {
            $this->actingAs($other)->post($this->path($mine, 'resolve'), $payload)->assertForbidden();
            $this->actingAs($other)->post($this->path($unassigned, 'resolve'), $payload)->assertForbidden();
            $this->actingAs($assignee)->post($this->path($unassigned, 'resolve'), $payload)->assertForbidden(); // assignee of ANOTHER ticket
        }

        $this->assertSame($before, [$this->state($mine), $this->state($unassigned)]);
        $this->assertSame($trace, $this->trace());
        $this->assertSame(TicketStatus::IN_PROGRESS, $mine->fresh()->status);
    }

    /* =========================================================== 3. reopen */

    public function test_employee_reopening_a_ticket_that_is_not_theirs_with_invalid_input_gets_403(): void
    {
        $stranger = $this->employee();
        [$resolved] = $this->resolvedTicket();
        [$closed] = $this->closedTicket();
        [$progress] = $this->assignedTicket();
        $tickets = [$resolved, $closed, $progress];
        $before = array_map(fn ($t) => $this->state($t), $tickets);
        $trace = $this->trace();

        foreach ($tickets as $t) {
            foreach ([[], ['reason' => ''], ['reason' => 'x'], ['reason' => 'A perfectly valid reason']] as $payload) {
                $this->actingAs($stranger)->post($this->path($t, 'reopen'), $payload)->assertForbidden();
            }
            $this->actingAs($stranger)->postJson($this->path($t, 'reopen'), ['reason' => ''])->assertForbidden();
        }

        $this->assertSame($before, array_map(fn ($t) => $this->state($t), $tickets));
        $this->assertSame($trace, $this->trace());
    }

    public function test_reopen_is_403_for_technicians_and_for_the_owner_when_the_status_does_not_allow_it(): void
    {
        [$resolved, , $assignee] = $this->resolvedTicket(); // only the owner or an admin may reopen
        [$progress, $pOwner] = $this->assignedTicket();      // IN_PROGRESS: TicketPolicy::reopen is false for everyone
        $admin = $this->admin();
        $trace = $this->trace();

        $this->actingAs($assignee)->post($this->path($resolved, 'reopen'), ['reason' => ''])->assertForbidden();
        $this->actingAs($assignee)->post($this->path($resolved, 'reopen'), ['reason' => 'A perfectly valid reason'])->assertForbidden();
        $this->actingAs($pOwner)->post($this->path($progress, 'reopen'), ['reason' => ''])->assertForbidden();
        $this->actingAs($admin)->post($this->path($progress, 'reopen'), ['reason' => ''])->assertForbidden();

        $this->assertSame($trace, $this->trace());
        $this->assertSame(TicketStatus::RESOLVED, $resolved->fresh()->status);
        $this->assertSame(TicketStatus::IN_PROGRESS, $progress->fresh()->status);
    }

    /* =========================================================== 5. authorized users with invalid input */

    public function test_authorized_users_with_invalid_input_still_get_the_validation_response(): void
    {
        [$progress, $owner, $tech] = $this->assignedTicket();
        [$resolved, $rOwner] = $this->resolvedTicket();
        $admin = $this->admin();
        $before = [$this->state($progress), $this->state($resolved)];
        $trace = $this->trace();

        // resolve: the assigned technician
        $this->actingAs($tech)->post($this->path($progress, 'resolve'), ['resolution_notes' => ''])->assertSessionHasErrors('resolution_notes');
        $this->actingAs($tech)->post($this->path($progress, 'resolve'), ['resolution_notes' => 'short'])->assertSessionHasErrors('resolution_notes');
        $this->actingAs($tech)->post($this->path($progress, 'resolve'), [])->assertSessionHasErrors('resolution_notes');

        // reopen: the owner and an admin
        $this->actingAs($rOwner)->post($this->path($resolved, 'reopen'), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($rOwner)->post($this->path($resolved, 'reopen'), ['reason' => '   '])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post($this->path($resolved, 'reopen'), ['reason' => 'x'])->assertSessionHasErrors('reason');

        // comment / internal note: owner, assigned technician, admin
        $this->actingAs($owner)->post($this->path($progress, 'comments'), ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($owner)->post($this->path($progress, 'comments'), ['body' => str_repeat('x', 5001)])->assertSessionHasErrors('body');
        $this->actingAs($tech)->post($this->path($progress, 'comments'), ['body' => '   '])->assertSessionHasErrors('body');
        $this->actingAs($tech)->post($this->path($progress, 'comments'), ['body' => '', 'is_internal' => '1'])->assertSessionHasErrors('body');
        $this->actingAs($admin)->post($this->path($progress, 'comments'), ['body' => '', 'is_internal' => '1'])->assertSessionHasErrors('body');

        $this->assertSame($before, [$this->state($progress), $this->state($resolved)]);
        $this->assertSame($trace, $this->trace(), 'invalid input is rejected without writing anything');
    }

    public function test_authorized_users_with_invalid_input_get_422_for_json_clients(): void
    {
        [$progress, $owner, $tech] = $this->assignedTicket();
        [$resolved, $rOwner] = $this->resolvedTicket();

        $this->actingAs($tech)->postJson($this->path($progress, 'resolve'), ['resolution_notes' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors('resolution_notes');
        $this->actingAs($rOwner)->postJson($this->path($resolved, 'reopen'), ['reason' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->actingAs($owner)->postJson($this->path($progress, 'comments'), ['body' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('body');
    }

    /* =========================================================== 6. deactivated users */

    public function test_deactivated_users_cannot_perform_any_ticket_action(): void
    {
        [$progress, $owner, $tech] = $this->assignedTicket();
        [$resolved, $rOwner] = $this->resolvedTicket();
        $admin = $this->admin();
        foreach ([$owner, $tech, $rOwner, $admin] as $u) {
            $u->forceFill(['is_active' => false])->save();
        }
        $before = [$this->state($progress), $this->state($resolved)];
        $trace = $this->trace();

        foreach ([['body' => 'valid'], ['body' => '']] as $payload) {
            $this->actingAs($owner)->post($this->path($progress, 'comments'), $payload)->assertRedirect(route('login'));
            $this->actingAs($admin)->post($this->path($progress, 'comments'), $payload + ['is_internal' => '1'])->assertRedirect(route('login'));
        }
        foreach ([['resolution_notes' => 'A perfectly valid resolution note.'], ['resolution_notes' => '']] as $payload) {
            $this->actingAs($tech)->post($this->path($progress, 'resolve'), $payload)->assertRedirect(route('login'));
        }
        foreach ([['reason' => 'A perfectly valid reason'], ['reason' => '']] as $payload) {
            $this->actingAs($rOwner)->post($this->path($resolved, 'reopen'), $payload)->assertRedirect(route('login'));
            $this->actingAs($admin)->post($this->path($resolved, 'reopen'), $payload)->assertRedirect(route('login'));
        }

        $this->assertSame($before, [$this->state($progress), $this->state($resolved)]);
        $this->assertSame($trace, $this->trace());
    }

    public function test_a_user_deactivated_in_the_database_is_refused_even_if_the_request_user_object_still_says_active(): void
    {
        [$progress, $owner, $tech] = $this->assignedTicket();
        [$resolved, $rOwner] = $this->resolvedTicket();
        foreach ([$owner, $tech, $rOwner] as $u) {
            $this->deactivateBehindTheScenes($u);
            $this->assertTrue($u->is_active, 'precondition: stale object');
        }
        $before = [$this->state($progress), $this->state($resolved)];
        $trace = $this->trace();

        // The "active" middleware sees the stale object and lets the request through: the FormRequest must refuse it
        // with 403 BEFORE validation, for invalid and for valid input alike.
        $this->actingAs($owner)->post($this->path($progress, 'comments'), ['body' => ''])->assertForbidden();
        $this->actingAs($owner)->post($this->path($progress, 'comments'), ['body' => 'valid'])->assertForbidden();
        $this->actingAs($tech)->post($this->path($progress, 'resolve'), ['resolution_notes' => 'short'])->assertForbidden();
        $this->actingAs($tech)->post($this->path($progress, 'resolve'), ['resolution_notes' => 'A perfectly valid resolution note.'])->assertForbidden();
        $this->actingAs($tech)->post($this->path($progress, 'comments'), ['body' => '', 'is_internal' => '1'])->assertForbidden();
        $this->actingAs($rOwner)->post($this->path($resolved, 'reopen'), ['reason' => ''])->assertForbidden();
        $this->actingAs($rOwner)->post($this->path($resolved, 'reopen'), ['reason' => 'A perfectly valid reason'])->assertForbidden();

        $this->assertSame($before, [$this->state($progress), $this->state($resolved)]);
        $this->assertSame($trace, $this->trace());
    }

    public function test_a_user_demoted_in_the_database_loses_the_old_privileges_even_with_a_stale_user_object(): void
    {
        [$progress, , $tech] = $this->assignedTicket();
        $admin = $this->admin();
        $this->demote($tech);  // still the assignee in the database, but no longer a technician
        $this->demote($admin); // no longer an admin
        $this->assertTrue($tech->isTechnician() && $admin->isAdmin(), 'precondition: stale objects');
        $before = $this->state($progress);
        $trace = $this->trace();

        $this->actingAs($tech)->post($this->path($progress, 'resolve'), ['resolution_notes' => 'short'])->assertForbidden();
        $this->actingAs($tech)->post($this->path($progress, 'resolve'), ['resolution_notes' => 'A perfectly valid resolution note.'])->assertForbidden();
        $this->actingAs($tech)->post($this->path($progress, 'comments'), ['body' => '', 'is_internal' => '1'])->assertForbidden();
        $this->actingAs($admin)->post($this->path($progress, 'comments'), ['body' => '', 'is_internal' => '1'])->assertForbidden();
        $this->actingAs($admin)->post($this->path($progress, 'comments'), ['body' => ''])->assertForbidden(); // now just a stranger employee

        $this->assertSame($before, $this->state($progress));
        $this->assertSame($trace, $this->trace());
    }

    /* =========================================================== 7. admin */

    public function test_admin_keeps_the_rights_the_policy_grants(): void
    {
        [$progress] = $this->assignedTicket();
        [$resolved] = $this->resolvedTicket();
        $admin = $this->admin();

        // may comment and write internal notes on any ticket
        $this->actingAs($admin)->post($this->path($progress, 'comments'), ['body' => 'Admin public comment'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post($this->path($progress, 'comments'), ['body' => 'Admin internal note', 'is_internal' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(2, TicketComment::where('ticket_id', $progress->id)->where('user_id', $admin->id)->count());
        $this->assertSame(1, TicketComment::where('ticket_id', $progress->id)->where('is_internal_note', true)->count());

        // may reopen a RESOLVED ticket on the owner's behalf
        $this->actingAs($admin)->post($this->path($resolved, 'reopen'), ['reason' => 'Admin reopens for the owner'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::REOPENED, $resolved->fresh()->status);
    }

    public function test_admin_is_still_refused_where_the_policy_refuses_admins(): void
    {
        [$progress] = $this->assignedTicket(); // TicketPolicy::resolve is technician-only (the assignee), admin included
        $admin = $this->admin();
        $before = $this->state($progress);
        $trace = $this->trace();

        $this->actingAs($admin)->post($this->path($progress, 'resolve'), ['resolution_notes' => 'A perfectly valid resolution note.'])->assertForbidden();
        $this->actingAs($admin)->post($this->path($progress, 'resolve'), ['resolution_notes' => ''])->assertForbidden();

        $this->assertSame($before, $this->state($progress));
        $this->assertSame($trace, $this->trace());
    }

    /* =========================================================== route model binding */

    public function test_unknown_ticket_is_404_before_any_authorization_or_validation(): void
    {
        $employee = $this->employee();

        $this->actingAs($employee)->post('/tickets/999999/comments', ['body' => ''])->assertNotFound();
        $this->actingAs($employee)->post('/tickets/999999/resolve', [])->assertNotFound();
        $this->actingAs($employee)->post('/tickets/999999/reopen', [])->assertNotFound();
    }

    /* =========================================================== 8. normal workflow */

    public function test_normal_workflow_still_runs_end_to_end_over_http(): void
    {
        $emp = $this->employee();
        $tech = $this->technician();
        $admin = $this->admin();
        $cat = $this->category();

        $this->actingAs($emp)->post('/tickets', ['subject' => 'VPN down', 'description' => 'Cannot connect', 'category_id' => $cat->id, 'priority' => 'medium'])->assertRedirect();
        $ticket = Ticket::firstOrFail();
        $this->assertSame(TicketStatus::OPEN, $ticket->status);

        $this->actingAs($admin)->post($this->path($ticket, 'assign'), ['technician_id' => $tech->id])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);

        $this->actingAs($emp)->post($this->path($ticket, 'comments'), ['body' => 'Any news?'])->assertSessionHasNoErrors();
        $this->actingAs($tech)->post($this->path($ticket, 'comments'), ['body' => 'Looking into it.'])->assertSessionHasNoErrors();
        $this->actingAs($tech)->post($this->path($ticket, 'comments'), ['body' => 'Profile is corrupt', 'is_internal' => '1'])->assertSessionHasNoErrors();

        $this->actingAs($tech)->post($this->path($ticket, 'resolve'), ['resolution_notes' => 'Recreated the VPN profile.'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);

        $this->actingAs($emp)->post($this->path($ticket, 'reopen'), ['reason' => 'Still failing today'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::REOPENED, $ticket->fresh()->status);

        $this->actingAs($tech)->post($this->path($ticket, 'start'))->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);

        $this->actingAs($tech)->post($this->path($ticket, 'resolve'), ['resolution_notes' => 'Replaced the network card.'])->assertSessionHasNoErrors();
        $this->actingAs($emp)->post($this->path($ticket, 'close'))->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::CLOSED, $ticket->fresh()->status);

        // a CLOSED ticket accepts no more comments (TicketPolicy::comment) and can be reopened by an admin
        $this->actingAs($emp)->post($this->path($ticket, 'comments'), ['body' => 'late reply'])->assertForbidden();
        $this->actingAs($admin)->post($this->path($ticket, 'reopen'), ['reason' => 'Audit requested reopen'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::REOPENED, $ticket->fresh()->status);

        $this->assertSame(3, TicketComment::count());
        $this->assertSame(1, TicketComment::where('is_internal_note', true)->count());
        // open, in_progress, resolved, reopened, in_progress, resolved, closed, reopened
        $this->assertSame(8, TicketStatusHistory::where('ticket_id', $ticket->id)->count());
        $this->assertSame(2, (int) $ticket->fresh()->reopen_count);
    }
}
