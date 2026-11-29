<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Events\TicketCommentAdded;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Calls TicketWorkflowService DIRECTLY (no controller, no policy middleware) to prove the rules of
 * TicketPolicy hold for every entry point: console commands, jobs, future APIs, tinker, etc.
 */
class ServiceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function wf(): TicketWorkflowService
    {
        return app(TicketWorkflowService::class);
    }

    private function assertForbidden(callable $action, string $why = ''): void
    {
        try {
            $action();
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode(), $why);

            return;
        }
        $this->fail('Expected a 403 HttpException. '.$why);
    }

    /* ------------------------------------------------------------ public comments */

    public function test_owner_assigned_technician_and_admin_may_comment(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $admin = $this->admin();

        $this->wf()->addComment($ticket, $owner, 'from owner');
        $this->wf()->addComment($ticket, $tech, 'from tech');
        $this->wf()->addComment($ticket, $admin, 'from admin');

        $this->assertSame(3, TicketComment::where('ticket_id', $ticket->id)->count());
    }

    public function test_other_employee_cannot_comment(): void
    {
        [$ticket] = $this->assignedTicket();
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $this->employee(), 'intruder'), 'cross-user');
        $this->assertSame(0, TicketComment::count());
    }

    public function test_unassigned_technician_cannot_comment(): void
    {
        [$ticket] = $this->assignedTicket();
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $this->technician(), 'not mine'), 'other technician');
        $this->assertSame(0, TicketComment::count());
    }

    public function test_technician_cannot_comment_on_a_ticket_that_is_not_assigned_yet(): void
    {
        $ticket = $this->makeTicket();
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $this->technician(), 'premature'));
        $this->assertSame(0, TicketComment::count());
    }

    /* ------------------------------------------------------------ internal notes */

    public function test_employee_owner_cannot_create_internal_notes(): void
    {
        [$ticket, $owner] = $this->assignedTicket();
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $owner, 'sneaky', true));
        $this->assertSame(0, TicketComment::count());
    }

    public function test_other_employee_cannot_create_internal_notes(): void
    {
        [$ticket] = $this->assignedTicket();
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $this->employee(), 'sneaky', true));
        $this->assertSame(0, TicketComment::count());
    }

    public function test_unassigned_technician_cannot_create_internal_notes(): void
    {
        [$ticket] = $this->assignedTicket();
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $this->technician(), 'not mine', true));
        $this->assertSame(0, TicketComment::count());
    }

    public function test_assigned_technician_and_admin_may_create_internal_notes(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();

        $a = $this->wf()->addComment($ticket, $tech, 'root cause: PSU', true);
        $b = $this->wf()->addComment($ticket, $this->admin(), 'escalate', true);

        $this->assertTrue($a->is_internal_note);
        $this->assertTrue($b->is_internal_note);
    }

    /* ------------------------------------------------------------ inactive and stale actors */

    public function test_deactivated_users_of_every_role_cannot_comment(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $admin = $this->admin();

        foreach ([$owner, $tech, $admin] as $user) {
            $user->forceFill(['is_active' => false])->save();
            $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $user->fresh(), 'ghost'), $user->role->value);
        }
        $this->assertSame(0, TicketComment::count());
    }

    public function test_stale_in_memory_model_cannot_bypass_a_deactivation_done_in_the_database(): void
    {
        [$ticket, $owner] = $this->assignedTicket();
        User::query()->whereKey($owner->id)->update(['is_active' => false]); // $owner in memory still says active
        $this->assertTrue($owner->is_active);

        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $owner, 'stale'));
        $this->assertSame(0, TicketComment::count());
    }

    public function test_stale_role_cannot_be_used_to_gain_admin_rights(): void
    {
        [$ticket] = $this->assignedTicket();
        $demoted = $this->admin();
        User::query()->whereKey($demoted->id)->update(['role' => 'employee']); // in-memory model still 'admin'
        $this->assertTrue($demoted->isAdmin());

        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $demoted, 'still admin?', true));
        $this->assertSame(0, TicketComment::count());
    }

    public function test_stale_ticket_model_cannot_bypass_reassignment(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $stale = $ticket->fresh(); // in-memory copy still points to $tech
        $other = $this->technician();
        $this->wf()->assign($ticket->fresh(), $other, $this->admin()); // reassigned in DB

        $this->assertForbidden(fn () => $this->wf()->addComment($stale, $tech, 'I was removed', true));
        $this->assertSame(0, TicketComment::count());
    }

    public function test_unsaved_user_is_refused(): void
    {
        $ticket = $this->makeTicket();
        $ghost = User::factory()->employee()->make();
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $ghost, 'who am I'));
    }

    /* ------------------------------------------------------------ closed ticket / empty body */

    public function test_closed_ticket_rejects_comments_even_from_authorized_users(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $this->wf()->close($ticket, $owner);
        $admin = $this->admin();

        foreach ([$owner, $admin] as $user) {
            try {
                $this->wf()->addComment($ticket->fresh(), $user, 'late');
                $this->fail('Expected ValidationException');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('body', $e->errors());
            }
        }
        $this->assertSame(0, TicketComment::count());
    }

    public function test_closed_ticket_comment_is_decided_on_the_fresh_row_not_the_stale_model(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $stale = $ticket->fresh(); // RESOLVED in memory
        $this->wf()->close($ticket, $owner); // CLOSED in the database

        $this->assertSame(TicketStatus::RESOLVED, $stale->status);
        $this->expectException(ValidationException::class);
        $this->wf()->addComment($stale, $owner, 'race');
    }

    public function test_blank_comment_is_rejected_by_the_service(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $this->expectException(ValidationException::class);
        $this->wf()->addComment($ticket, $owner, "   \n ");
    }

    /* ------------------------------------------------------------ denied attempts leave no trace */

    public function test_denied_comment_creates_no_audit_activity_or_event(): void
    {
        [$ticket] = $this->assignedTicket();
        Event::fake([TicketCommentAdded::class]);
        $auditBefore = AuditLog::count();
        $activitiesBefore = $ticket->activities()->count();

        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $this->employee(), 'intruder'));

        $this->assertSame($auditBefore, AuditLog::count());
        $this->assertSame($activitiesBefore, $ticket->activities()->count());
        Event::assertNotDispatched(TicketCommentAdded::class);
    }

    public function test_allowed_comment_dispatches_the_event_once(): void
    {
        [$ticket, $owner] = $this->assignedTicket();
        Event::fake([TicketCommentAdded::class]);

        $this->wf()->addComment($ticket, $owner, 'hello');

        Event::assertDispatchedTimes(TicketCommentAdded::class, 1);
    }

    /* ------------------------------------------------------------ other mutating operations */

    public function test_assign_and_priority_require_an_admin_who_is_still_active_in_the_database(): void
    {
        $ticket = $this->makeTicket();
        $tech = $this->technician();
        $admin = $this->admin();
        User::query()->whereKey($admin->id)->update(['is_active' => false]); // stale model says active

        $this->assertForbidden(fn () => $this->wf()->assign($ticket, $tech, $admin), 'assign');
        $this->assertForbidden(fn () => $this->wf()->changePriority($ticket, \App\Enums\TicketPriority::HIGH, $admin), 'priority');
        $this->assertNull($ticket->fresh()->assigned_to_id);
        $this->assertSame(TicketStatus::OPEN, $ticket->fresh()->status);
    }

    public function test_non_admins_cannot_assign_or_change_priority_via_service(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $tech = $this->technician();

        foreach ([$owner, $this->technician(), $tech] as $actor) {
            $this->assertForbidden(fn () => $this->wf()->assign($ticket, $tech, $actor), 'assign by '.$actor->role->value);
            $this->assertForbidden(fn () => $this->wf()->changePriority($ticket, \App\Enums\TicketPriority::HIGH, $actor), 'priority by '.$actor->role->value);
        }
        $this->assertNull($ticket->fresh()->assigned_to_id);
    }

    public function test_only_the_assigned_active_technician_can_resolve_via_service(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();

        foreach ([$owner, $this->technician(), $this->admin()] as $actor) {
            $this->assertForbidden(fn () => $this->wf()->resolve($ticket, $actor, 'notes'), 'resolve by '.$actor->role->value);
        }
        User::query()->whereKey($tech->id)->update(['is_active' => false]); // stale $tech says active
        $this->assertForbidden(fn () => $this->wf()->resolve($ticket, $tech, 'notes'), 'stale inactive technician');
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
    }

    public function test_close_and_reopen_are_limited_to_owner_or_admin_via_service(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $stranger = $this->employee();
        $tech = $ticket->technician;

        foreach ([$stranger, $tech] as $actor) {
            $this->assertForbidden(fn () => $this->wf()->close($ticket, $actor), 'close by '.$actor->role->value);
            $this->assertForbidden(fn () => $this->wf()->reopen($ticket, $actor, 'nope'), 'reopen by '.$actor->role->value);
        }
        User::query()->whereKey($owner->id)->update(['is_active' => false]);
        $this->assertForbidden(fn () => $this->wf()->close($ticket, $owner), 'stale inactive owner');
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);
    }

    public function test_only_active_employees_can_create_tickets_via_service(): void
    {
        $data = ['subject' => 's', 'description' => 'd', 'category_id' => $this->category()->id, 'priority' => 'low'];
        $inactive = $this->employee();
        User::query()->whereKey($inactive->id)->update(['is_active' => false]);

        foreach ([$this->technician(), $this->admin(), $inactive] as $actor) {
            $this->assertForbidden(fn () => $this->wf()->create($actor, $data), $actor->role->value);
        }
        $this->assertSame(0, Ticket::count());
    }
}
