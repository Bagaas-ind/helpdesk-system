<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Events\TicketCommentAdded;
use App\Events\TicketStatusChanged;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Every mutating service method must judge the actor (and the assignment target) on CURRENT database
 * state. The User objects handed in below are deliberately STALE: the database is changed behind their back.
 */
class ActorFreshnessTest extends TestCase
{
    use RefreshDatabase;

    /** Inputs that are "empty" for the service: it trims before checking. */
    private const BLANK = ['', '   ', "\n\t  \n"];

    private function wf(): TicketWorkflowService
    {
        return app(TicketWorkflowService::class);
    }

    /** Changes the role in the DB only – the in-memory object keeps the old role (stale). */
    private function demote(User $user, UserRole $to = UserRole::EMPLOYEE): User
    {
        User::query()->whereKey($user->id)->update(['role' => $to->value]);

        return $user; // stale: still says the old role
    }

    private function deactivate(User $user): User
    {
        User::query()->whereKey($user->id)->update(['is_active' => false]);

        return $user; // stale: still says active
    }

    private function assertForbidden(callable $action, string $why): void
    {
        try {
            $action();
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode(), $why);

            return;
        }
        $this->fail('Expected 403: '.$why);
    }

    /**
     * The caller is ACTIVE but has no authority. It must get 403 – a ValidationException here would mean the
     * service answered input validation BEFORE authorization (which leaks information to an unauthorized caller).
     */
    private function assertForbiddenNotValidated(callable $action, string $why): void
    {
        try {
            $action();
        } catch (ValidationException $e) {
            $this->fail('Got a validation error instead of 403 ('.$why.'): '.json_encode($e->errors()));
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode(), $why);

            return;
        }
        $this->fail('Expected 403: '.$why);
    }

    /** The caller IS authorized, so empty input must be reported as a validation error on $key (not as 403). */
    private function assertValidationError(callable $action, string $key, string $why): void
    {
        try {
            $action();
        } catch (HttpException $e) {
            $this->fail('Got HTTP '.$e->getStatusCode().' for an authorized actor instead of a validation error ('.$why.')');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors(), $why);

            return;
        }
        $this->fail('Expected a ValidationException on "'.$key.'": '.$why);
    }

    /** Row counts of everything a comment / status change may write. A denied or invalid call must not move any of them. */
    private function trace(): array
    {
        return [
            TicketComment::count(), TicketActivity::count(), TicketAttachment::count(),
            AuditLog::count(), TicketStatusHistory::count(),
        ];
    }

    private function closedTicket(): array
    {
        [$ticket, $owner, $tech] = $this->resolvedTicket();
        $this->wf()->close($ticket, $owner);

        return [$ticket->fresh(), $owner, $tech];
    }

    private function snapshot(Ticket $t): array
    {
        $f = $t->fresh();

        return [
            $f->status, $f->assigned_to_id, $f->priority, (int) $f->reopen_count, $f->resolution_notes,
            TicketStatusHistory::where('ticket_id', $t->id)->count(),
            AuditLog::count(),
        ];
    }

    private function reopenedTicket(): array
    {
        [$ticket, $owner, $tech] = $this->resolvedTicket();
        $this->wf()->reopen($ticket, $owner, 'came back');

        return [$ticket->fresh(), $owner, $tech];
    }

    /* =========================================================== demoted admin */

    public function test_admin_demoted_to_employee_loses_every_admin_operation(): void
    {
        $ticket = $this->makeTicket();
        $tech = $this->technician();
        $admin = $this->demote($this->admin());
        $this->assertTrue($admin->isAdmin(), 'precondition: object is stale');
        $before = $this->snapshot($ticket);

        $this->assertForbidden(fn () => $this->wf()->assign($ticket, $tech, $admin), 'assign');
        $this->assertForbidden(fn () => $this->wf()->changePriority($ticket, TicketPriority::HIGH, $admin), 'priority');
        $this->assertSame($before, $this->snapshot($ticket), 'nothing changed');
    }

    public function test_demoted_admin_cannot_close_or_reopen_on_behalf_of_the_owner(): void
    {
        [$ticket] = $this->resolvedTicket();
        $admin = $this->demote($this->admin());
        $before = $this->snapshot($ticket);

        $this->assertForbidden(fn () => $this->wf()->close($ticket, $admin, 'closing for them'), 'close');
        $this->assertForbidden(fn () => $this->wf()->reopen($ticket, $admin, 'reopening for them'), 'reopen');
        $this->assertSame($before, $this->snapshot($ticket));
    }

    public function test_demoted_admin_cannot_read_or_write_internal_notes(): void
    {
        [$ticket] = $this->assignedTicket();
        $admin = $this->demote($this->admin());

        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $admin, 'note', true), 'internal note');
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $admin, 'comment'), 'public comment on a ticket that is not theirs');
        $this->assertSame(0, TicketComment::count());
    }

    /* =========================================================== demoted technician */

    public function test_technician_demoted_to_employee_loses_every_technician_operation_even_if_still_assigned(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $this->demote($tech);
        $this->assertTrue($tech->isTechnician(), 'precondition: object is stale');
        $this->assertSame($tech->id, $ticket->fresh()->assigned_to_id, 'precondition: still the assignee');
        $before = $this->snapshot($ticket);

        $this->assertForbidden(fn () => $this->wf()->resolve($ticket, $tech, 'Fixed it'), 'resolve');
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $tech, 'internal', true), 'internal note');
        $this->assertSame($before, $this->snapshot($ticket));
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
    }

    public function test_demoted_technician_cannot_start_work_on_a_reopened_ticket(): void
    {
        [$ticket, , $tech] = $this->reopenedTicket();
        $this->demote($tech);
        $before = $this->snapshot($ticket);

        $this->assertForbidden(fn () => $this->wf()->startWork($ticket, $tech), 'startWork');
        $this->assertSame($before, $this->snapshot($ticket));
        $this->assertSame(TicketStatus::REOPENED, $ticket->fresh()->status);
    }

    public function test_technician_demoted_to_employee_cannot_upload_via_attachment_service(): void
    {
        Storage::fake('local');
        [$ticket, , $tech] = $this->assignedTicket();
        $this->demote($tech);

        $this->assertForbidden(fn () => app(AttachmentService::class)->store($ticket, $tech, UploadedFile::fake()->createWithContent('a.txt', 'x'), null, true), 'upload');
        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /* =========================================================== employees may not do staff operations */

    public function test_employee_cannot_perform_admin_or_technician_operations_at_any_status(): void
    {
        $owner = $this->employee();
        $other = $this->employee();
        $tech = $this->technician();

        $open = $this->makeTicket($owner);
        [$progress] = $this->assignedTicket($this->employee(), $tech);
        [$resolved, $rOwner] = $this->resolvedTicket();
        [$reopened] = $this->reopenedTicket();

        foreach ([$owner, $other, $rOwner] as $emp) {
            foreach ([$open, $progress, $resolved, $reopened] as $t) {
                $this->assertForbidden(fn () => $this->wf()->assign($t, $tech, $emp), 'assign');
                $this->assertForbidden(fn () => $this->wf()->changePriority($t, TicketPriority::HIGH, $emp), 'priority');
                $this->assertForbidden(fn () => $this->wf()->resolve($t, $emp, 'notes'), 'resolve');
                $this->assertForbidden(fn () => $this->wf()->startWork($t, $emp), 'startWork');
            }
        }
        $this->assertSame(TicketStatus::OPEN, $open->fresh()->status);
        $this->assertSame(TicketStatus::IN_PROGRESS, $progress->fresh()->status);
        $this->assertSame(TicketStatus::RESOLVED, $resolved->fresh()->status);
        $this->assertSame(TicketStatus::REOPENED, $reopened->fresh()->status);
    }

    public function test_employee_with_a_forged_in_memory_role_gets_no_privileges(): void
    {
        Storage::fake('local');
        [$ticket, $owner] = $this->assignedTicket();
        $tech = $this->technician();
        $owner->forceFill(['role' => UserRole::ADMIN]); // never saved: only the object lies
        $this->assertTrue($owner->isAdmin());

        $this->assertForbidden(fn () => $this->wf()->assign($ticket, $tech, $owner), 'assign');
        $this->assertForbidden(fn () => $this->wf()->changePriority($ticket, TicketPriority::CRITICAL, $owner), 'priority');
        $this->assertForbidden(fn () => $this->wf()->addComment($ticket, $owner, 'forged internal note', true), 'internal note');

        // Attachment uploaded with a forged "staff" object must NOT become internal evidence.
        $a = app(AttachmentService::class)->store($ticket, $owner, UploadedFile::fake()->createWithContent('a.txt', 'x'), null, true);
        $this->assertFalse($a->is_internal);
    }

    public function test_technician_can_only_act_on_assigned_tickets(): void
    {
        [$mine, , $tech] = $this->assignedTicket();
        [$theirs] = $this->assignedTicket();

        $this->assertForbidden(fn () => $this->wf()->resolve($theirs, $tech, 'not mine'), 'resolve other technician ticket');
        $this->wf()->resolve($mine, $tech, 'mine');
        $this->assertSame(TicketStatus::RESOLVED, $mine->fresh()->status);
        $this->assertSame(TicketStatus::IN_PROGRESS, $theirs->fresh()->status);
    }

    /* =========================================================== deactivated actors, every method */

    public function test_deactivated_actor_is_refused_by_every_mutating_method_even_with_a_stale_object(): void
    {
        $tech = $this->technician();
        $openTicket = $this->makeTicket($owner = $this->employee());
        [$progress, $pOwner, $pTech] = $this->assignedTicket();
        [$resolved, $rOwner, $rTech] = $this->resolvedTicket();
        [$reopened, , $reTech] = $this->reopenedTicket();
        $admin = $this->admin();
        $data = ['subject' => 's', 'description' => 'd', 'category_id' => $this->category()->id, 'priority' => 'low'];

        $this->deactivate($owner);
        $this->deactivate($pTech);
        $this->deactivate($rOwner);
        $this->deactivate($reTech);
        $this->deactivate($admin);
        $this->deactivate($pOwner);
        $before = Ticket::count();

        $this->assertForbidden(fn () => $this->wf()->create($owner, $data), 'create');
        $this->assertForbidden(fn () => $this->wf()->assign($openTicket, $tech, $admin), 'assign');
        $this->assertForbidden(fn () => $this->wf()->changePriority($openTicket, TicketPriority::HIGH, $admin), 'changePriority');
        $this->assertForbidden(fn () => $this->wf()->startWork($reopened, $reTech), 'startWork');
        $this->assertForbidden(fn () => $this->wf()->resolve($progress, $pTech, 'notes'), 'resolve');
        $this->assertForbidden(fn () => $this->wf()->close($resolved, $rOwner), 'close');
        $this->assertForbidden(fn () => $this->wf()->reopen($resolved, $rOwner, 'why'), 'reopen');
        $this->assertForbidden(fn () => $this->wf()->addComment($progress, $pOwner, 'hi'), 'addComment');

        $this->assertSame($before, Ticket::count());
        $this->assertSame(TicketStatus::OPEN, $openTicket->fresh()->status);
        $this->assertSame(TicketStatus::RESOLVED, $resolved->fresh()->status);
        $this->assertSame(TicketStatus::IN_PROGRESS, $progress->fresh()->status);
        $this->assertSame(TicketStatus::REOPENED, $reopened->fresh()->status);
    }

    public function test_authorization_is_checked_before_input_validation(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $this->deactivate($tech);

        // blank notes would be a ValidationException for an authorized actor; an unauthorized one must get 403
        $this->assertForbidden(fn () => $this->wf()->resolve($ticket, $tech, '   '), 'resolve with blank notes');
        $this->assertForbidden(fn () => $this->wf()->reopen($ticket, $this->deactivate($owner), ''), 'reopen with blank reason');
    }

    /* =========================================================== assignment target */

    public function test_inactive_technician_cannot_be_assigned_even_when_the_passed_object_says_active(): void
    {
        $ticket = $this->makeTicket();
        $tech = $this->deactivate($this->technician());
        $this->assertTrue($tech->is_active, 'precondition: stale object');

        $this->assertInvalidAssignment($ticket, $tech);
    }

    public function test_technician_who_was_demoted_cannot_be_assigned_even_when_the_passed_object_says_technician(): void
    {
        $ticket = $this->makeTicket();
        $tech = $this->demote($this->technician());
        $this->assertTrue($tech->isTechnician(), 'precondition: stale object');

        $this->assertInvalidAssignment($ticket, $tech);
    }

    public function test_employee_admin_and_unsaved_users_are_invalid_assignment_targets(): void
    {
        $ticket = $this->makeTicket();
        foreach ([$this->employee(), $this->admin(), User::factory()->technician()->make()] as $bad) {
            $this->assertInvalidAssignment($ticket, $bad);
        }
    }

    public function test_employee_forged_in_memory_as_technician_cannot_be_assigned(): void
    {
        $ticket = $this->makeTicket();
        $emp = $this->employee();
        $emp->forceFill(['role' => UserRole::TECHNICIAN]); // not saved

        $this->assertInvalidAssignment($ticket, $emp);
    }

    public function test_technician_promoted_or_changed_in_db_is_judged_on_database_state(): void
    {
        // an employee promoted to technician in the DB is a valid target although the object still says employee
        $ticket = $this->makeTicket();
        $stale = $this->employee();
        $this->demote($stale, UserRole::TECHNICIAN);
        $this->assertTrue($stale->isEmployee());

        $this->wf()->assign($ticket, $stale, $this->admin());

        $this->assertSame($stale->id, $ticket->fresh()->assigned_to_id);
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
    }

    private function assertInvalidAssignment(Ticket $ticket, User $target): void
    {
        $admin = $this->admin();
        $before = $this->snapshot($ticket);
        try {
            $this->wf()->assign($ticket, $target, $admin);
            $this->fail('Assignment to an invalid target must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('technician_id', $e->errors());
        }
        $this->assertSame($before, $this->snapshot($ticket), 'no half-saved assignment');
    }

    /* =========================================================== admin promoted in DB / actor identity */

    public function test_a_user_promoted_to_admin_in_the_database_is_authorized_by_the_database_role(): void
    {
        $ticket = $this->makeTicket();
        $tech = $this->technician();
        $stale = $this->employee();
        $this->demote($stale, UserRole::ADMIN);
        $this->assertTrue($stale->isEmployee());

        $this->wf()->assign($ticket, $tech, $stale);

        $this->assertSame($tech->id, $ticket->fresh()->assigned_to_id);
        $this->assertEquals($stale->id, TicketStatusHistory::where('ticket_id', $ticket->id)->where('to_status', TicketStatus::IN_PROGRESS->value)->value('actor_id'));
    }

    /* =========================================================== workflow regression (service level) */

    public function test_full_lifecycle_including_reopen_cycles_still_works(): void
    {
        $owner = $this->employee();
        $tech = $this->technician();
        $admin = $this->admin();

        $ticket = $this->makeTicket($owner);
        $this->assertSame(TicketStatus::OPEN, $ticket->status);

        $this->wf()->changePriority($ticket, TicketPriority::HIGH, $admin);
        $this->assertSame(TicketPriority::HIGH, $ticket->fresh()->priority);

        $this->wf()->assign($ticket, $tech, $admin);
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);

        $this->wf()->addComment($ticket, $owner, 'any news?');
        $this->wf()->addComment($ticket, $tech, 'checking', false);
        $this->wf()->addComment($ticket, $tech, 'psu is dead', true);

        $this->wf()->resolve($ticket, $tech, 'PSU replaced');
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);

        $this->wf()->reopen($ticket, $owner, 'still failing');
        $this->assertSame(TicketStatus::REOPENED, $ticket->fresh()->status);
        $this->assertSame(1, (int) $ticket->fresh()->reopen_count);

        $this->wf()->startWork($ticket, $tech);
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);

        $this->wf()->resolve($ticket, $tech, 'Replaced motherboard');
        $this->wf()->close($ticket, $owner);
        $this->assertSame(TicketStatus::CLOSED, $ticket->fresh()->status);

        $this->wf()->reopen($ticket, $admin, 'audit requested reopen'); // admin may reopen a closed ticket
        $this->assertSame(TicketStatus::REOPENED, $ticket->fresh()->status);
        $this->assertSame(2, (int) $ticket->fresh()->reopen_count);

        $this->assertSame(3, TicketComment::count());
        $this->assertSame(1, TicketComment::where('is_internal_note', true)->count());
        // open, ->in_progress, ->resolved, ->reopened, ->in_progress, ->resolved, ->closed, ->reopened
        $this->assertSame(8, TicketStatusHistory::where('ticket_id', $ticket->id)->count());
    }

    public function test_admin_can_close_on_behalf_of_owner_only_with_a_note(): void
    {
        [$ticket] = $this->resolvedTicket();
        $admin = $this->admin();

        try {
            $this->wf()->close($ticket, $admin);
            $this->fail('A note is required when an admin closes for the owner.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('note', $e->errors());
        }
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);

        $this->wf()->close($ticket, $admin, 'Owner on leave, confirmed by phone');
        $this->assertSame(TicketStatus::CLOSED, $ticket->fresh()->status);
    }

    public function test_invalid_transitions_still_raise_validation_errors_for_authorized_actors(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();

        foreach ([
            fn () => $this->wf()->close($ticket, $owner), // IN_PROGRESS -> CLOSED
            fn () => $this->wf()->reopen($ticket, $owner, 'x'), // IN_PROGRESS -> REOPENED
            fn () => $this->wf()->startWork($ticket, $tech), // IN_PROGRESS -> IN_PROGRESS
        ] as $call) {
            try {
                $call();
                $this->fail('Expected an invalid transition.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('status', $e->errors());
            }
        }
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
    }

    public function test_http_endpoints_still_enforce_the_same_rules_for_demoted_users(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $admin = $this->admin();
        $newTech = $this->technician();

        $this->demote($admin);
        $this->actingAs($admin->fresh())->post("/tickets/{$ticket->id}/assign", ['technician_id' => $newTech->id])->assertForbidden();

        $this->demote($tech);
        $this->actingAs($tech->fresh())->post("/tickets/{$ticket->id}/resolve", ['resolution_notes' => 'nope'])->assertForbidden();

        $this->assertSame($tech->id, $ticket->fresh()->assigned_to_id);
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
    }

    /* =========================================================== authorization BEFORE validation – ACTIVE actors without authority */

    public function test_active_employee_resolving_with_blank_notes_gets_403_at_every_status(): void
    {
        $owner = $this->employee();
        $other = $this->employee();
        $tech = $this->technician();
        $open = $this->makeTicket($owner);
        [$progress, $pOwner] = $this->assignedTicket($this->employee(), $tech);
        [$resolved, $rOwner] = $this->resolvedTicket();
        [$reopened, $reOwner] = $this->reopenedTicket();
        $before = [$this->snapshot($open), $this->snapshot($progress), $this->snapshot($resolved), $this->snapshot($reopened)];
        $trace = $this->trace();

        // owners of the tickets and a stranger – all ACTIVE employees, none of them is a technician
        foreach ([$owner, $other, $pOwner, $rOwner, $reOwner] as $employee) {
            foreach ([$open, $progress, $resolved, $reopened] as $t) {
                foreach (self::BLANK as $blank) {
                    $this->assertForbiddenNotValidated(fn () => $this->wf()->resolve($t, $employee, $blank), 'employee resolve with blank notes ('.json_encode($blank).')');
                }
            }
        }

        $this->assertSame($before, [$this->snapshot($open), $this->snapshot($progress), $this->snapshot($resolved), $this->snapshot($reopened)]);
        $this->assertSame($trace, $this->trace(), 'nothing written');
    }

    public function test_active_employee_who_does_not_own_the_ticket_reopening_with_blank_reason_gets_403(): void
    {
        $stranger = $this->employee();
        [$resolved] = $this->resolvedTicket();
        [$closed] = $this->closedTicket();
        [$progress] = $this->assignedTicket(); // reopen is not even a legal transition here: authorization must still win
        $before = [$this->snapshot($resolved), $this->snapshot($closed), $this->snapshot($progress)];
        $trace = $this->trace();

        foreach ([$resolved, $closed, $progress] as $t) {
            foreach (self::BLANK as $blank) {
                $this->assertForbiddenNotValidated(fn () => $this->wf()->reopen($t, $stranger, $blank), 'non-owner employee reopen with blank reason ('.json_encode($blank).')');
            }
        }

        $this->assertSame($before, [$this->snapshot($resolved), $this->snapshot($closed), $this->snapshot($progress)]);
        $this->assertSame($trace, $this->trace());
        $this->assertSame(0, (int) $resolved->fresh()->reopen_count);
    }

    public function test_active_technician_reopening_with_blank_reason_gets_403_even_when_assigned(): void
    {
        [$resolved, , $assignee] = $this->resolvedTicket(); // only the owner or an admin may reopen
        $otherTech = $this->technician();
        $before = $this->snapshot($resolved);
        $trace = $this->trace();

        foreach ([$assignee, $otherTech] as $tech) {
            foreach (self::BLANK as $blank) {
                $this->assertForbiddenNotValidated(fn () => $this->wf()->reopen($resolved, $tech, $blank), 'technician reopen with blank reason');
            }
        }

        $this->assertSame($before, $this->snapshot($resolved));
        $this->assertSame($trace, $this->trace());
    }

    public function test_active_technician_who_is_not_the_assignee_resolving_with_blank_notes_gets_403(): void
    {
        [$mine, , $assignee] = $this->assignedTicket();
        $other = $this->technician();
        $unassigned = $this->makeTicket(); // OPEN, nobody assigned
        $before = [$this->snapshot($mine), $this->snapshot($unassigned)];
        $trace = $this->trace();

        foreach (self::BLANK as $blank) {
            $this->assertForbiddenNotValidated(fn () => $this->wf()->resolve($mine, $other, $blank), 'technician that is not the assignee');
            $this->assertForbiddenNotValidated(fn () => $this->wf()->resolve($unassigned, $other, $blank), 'technician on a ticket nobody is assigned to');
            $this->assertForbiddenNotValidated(fn () => $this->wf()->resolve($unassigned, $assignee, $blank), 'assignee of ANOTHER ticket');
        }

        $this->assertSame($before, [$this->snapshot($mine), $this->snapshot($unassigned)]);
        $this->assertSame($trace, $this->trace());
        $this->assertSame(TicketStatus::IN_PROGRESS, $mine->fresh()->status);
    }

    public function test_active_employee_who_does_not_own_the_ticket_posting_an_empty_comment_gets_403(): void
    {
        [$ticket] = $this->assignedTicket();
        [$closed] = $this->closedTicket();
        $stranger = $this->employee();
        $trace = $this->trace();

        foreach ([$ticket, $closed] as $t) { // CLOSED must not be leaked to someone who cannot even see the ticket
            foreach (self::BLANK as $blank) {
                $this->assertForbiddenNotValidated(fn () => $this->wf()->addComment($t, $stranger, $blank), 'stranger, public comment');
                $this->assertForbiddenNotValidated(fn () => $this->wf()->addComment($t, $stranger, $blank, true), 'stranger, internal note');
            }
        }

        $this->assertSame($trace, $this->trace());
    }

    public function test_active_technician_without_access_posting_an_empty_internal_note_gets_403(): void
    {
        [$ticket] = $this->assignedTicket();
        $unassigned = $this->makeTicket();
        [$closed] = $this->closedTicket();
        $outsider = $this->technician(); // active technician, assigned to none of these tickets
        $trace = $this->trace();

        foreach ([$ticket, $unassigned, $closed] as $t) {
            foreach (self::BLANK as $blank) {
                $this->assertForbiddenNotValidated(fn () => $this->wf()->addComment($t, $outsider, $blank, true), 'technician without access, internal note');
                $this->assertForbiddenNotValidated(fn () => $this->wf()->addComment($t, $outsider, $blank), 'technician without access, public comment');
            }
        }

        $this->assertSame($trace, $this->trace());
    }

    public function test_ticket_owner_posting_an_empty_internal_note_gets_403_because_notes_are_staff_only(): void
    {
        [$ticket, $owner] = $this->assignedTicket();
        [$closed, $closedOwner] = $this->closedTicket();
        $trace = $this->trace();

        foreach ([[$ticket, $owner], [$closed, $closedOwner]] as [$t, $employee]) {
            foreach (self::BLANK as $blank) {
                $this->assertForbiddenNotValidated(fn () => $this->wf()->addComment($t, $employee, $blank, true), 'owner (employee) writing an internal note');
            }
        }

        $this->assertSame($trace, $this->trace());
    }

    public function test_denied_blank_input_leaves_no_event_audit_activity_or_history(): void
    {
        [$progress, $owner, $tech] = $this->assignedTicket();
        [$resolved] = $this->resolvedTicket();
        $stranger = $this->employee();
        $otherTech = $this->technician();
        Event::fake([TicketCommentAdded::class, TicketStatusChanged::class]);
        $trace = $this->trace();

        $this->assertForbiddenNotValidated(fn () => $this->wf()->resolve($progress, $stranger, ''), 'resolve');
        $this->assertForbiddenNotValidated(fn () => $this->wf()->resolve($progress, $otherTech, ''), 'resolve');
        $this->assertForbiddenNotValidated(fn () => $this->wf()->reopen($resolved, $stranger, ''), 'reopen');
        $this->assertForbiddenNotValidated(fn () => $this->wf()->addComment($progress, $stranger, ''), 'comment');
        $this->assertForbiddenNotValidated(fn () => $this->wf()->addComment($progress, $otherTech, '', true), 'note');

        $this->assertSame($trace, $this->trace());
        Event::assertNotDispatched(TicketCommentAdded::class);
        Event::assertNotDispatched(TicketStatusChanged::class);
    }

    /* =========================================================== authorized actors still get VALIDATION errors for empty input */

    public function test_authorized_actor_with_blank_resolution_notes_gets_a_validation_error_not_403(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $before = $this->snapshot($ticket);
        $trace = $this->trace();

        foreach (self::BLANK as $blank) {
            $this->assertValidationError(fn () => $this->wf()->resolve($ticket, $tech, $blank), 'resolution_notes', 'assigned technician');
        }

        $this->assertSame($before, $this->snapshot($ticket));
        $this->assertSame($trace, $this->trace());
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
    }

    public function test_authorized_actor_with_blank_reopen_reason_gets_a_validation_error_not_403(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $admin = $this->admin();
        $before = $this->snapshot($ticket);
        $trace = $this->trace();

        foreach (self::BLANK as $blank) {
            $this->assertValidationError(fn () => $this->wf()->reopen($ticket, $owner, $blank), 'reason', 'owner');
            $this->assertValidationError(fn () => $this->wf()->reopen($ticket, $admin, $blank), 'reason', 'admin');
        }

        $this->assertSame($before, $this->snapshot($ticket));
        $this->assertSame($trace, $this->trace());
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);
        $this->assertSame(0, (int) $ticket->fresh()->reopen_count);
    }

    public function test_authorized_actor_with_an_empty_comment_or_note_gets_a_validation_error_not_403(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $admin = $this->admin();
        $trace = $this->trace();

        foreach (self::BLANK as $blank) {
            $this->assertValidationError(fn () => $this->wf()->addComment($ticket, $owner, $blank), 'body', 'owner, public comment');
            $this->assertValidationError(fn () => $this->wf()->addComment($ticket, $tech, $blank), 'body', 'assignee, public comment');
            $this->assertValidationError(fn () => $this->wf()->addComment($ticket, $tech, $blank, true), 'body', 'assignee, internal note');
            $this->assertValidationError(fn () => $this->wf()->addComment($ticket, $admin, $blank, true), 'body', 'admin, internal note');
        }

        $this->assertSame($trace, $this->trace(), 'nothing persisted');
    }

    public function test_closed_ticket_is_reported_to_authorized_actors_before_the_body_is_validated(): void
    {
        [$closed, $owner] = $this->closedTicket();
        $trace = $this->trace();

        try {
            $this->wf()->addComment($closed, $owner, '');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertSame([__('messages.errors.ticket_closed')], $e->errors()['body'], 'closed-ticket error, not the "required" error');
        }
        $this->assertSame($trace, $this->trace());
    }

    /* =========================================================== comment: the fresh actor is used everywhere */

    public function test_comment_uses_the_fresh_actor_for_author_attachment_activity_audit_and_event(): void
    {
        Storage::fake('local');
        [$ticket] = $this->assignedTicket();
        $stale = $this->employee();
        $this->demote($stale, UserRole::ADMIN); // promoted in the DB only
        $this->assertTrue($stale->isEmployee(), 'precondition: the object still says employee');
        Event::fake([TicketCommentAdded::class]);

        $comment = $this->wf()->addComment($ticket, $stale, '  escalating  ', true, [UploadedFile::fake()->createWithContent('e.txt', 'evidence')]);

        $this->assertSame('escalating', $comment->body);
        $this->assertTrue((bool) $comment->is_internal_note);
        $this->assertEquals($stale->id, $comment->user_id);
        $this->assertEquals($stale->id, TicketActivity::where('ticket_id', $ticket->id)->where('action', 'ticket.internal_note')->value('actor_id'));
        $this->assertEquals($stale->id, AuditLog::where('action', 'ticket.internal_note')->value('actor_id'));
        $attachment = TicketAttachment::where('comment_id', $comment->id)->first();
        $this->assertNotNull($attachment);
        $this->assertEquals($stale->id, $attachment->uploaded_by_id);
        $this->assertTrue((bool) $attachment->is_internal, 'uploader role comes from the database (admin), not from the stale object');
        Event::assertDispatchedTimes(TicketCommentAdded::class, 1);
        Event::assertDispatched(TicketCommentAdded::class, fn ($e) => $e->comment->is($comment)
            && (int) $e->author->id === (int) $stale->id
            && $e->author->isAdmin()
            && $e->author !== $stale);
    }

    /* =========================================================== normal workflow is unchanged */

    public function test_normal_workflow_still_runs_and_stores_trimmed_input(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $admin = $this->admin();

        $this->wf()->resolve($ticket, $tech, '  Replaced the PSU  ');
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);
        $this->assertSame('Replaced the PSU', $ticket->fresh()->resolution_notes);

        $this->wf()->reopen($ticket, $owner, '  still failing  ');
        $this->assertSame(TicketStatus::REOPENED, $ticket->fresh()->status);
        $this->assertSame('still failing', TicketStatusHistory::where('ticket_id', $ticket->id)->where('to_status', TicketStatus::REOPENED->value)->value('note'));

        $this->wf()->startWork($ticket, $tech);
        $public = $this->wf()->addComment($ticket, $owner, '  hello  ');
        $note = $this->wf()->addComment($ticket, $tech, '  root cause  ', true);
        $adminNote = $this->wf()->addComment($ticket, $admin, 'seen', true);

        $this->assertSame('hello', $public->body);
        $this->assertFalse((bool) $public->is_internal_note);
        $this->assertTrue((bool) $note->is_internal_note);
        $this->assertTrue((bool) $adminNote->is_internal_note);
        $this->assertSame(3, TicketComment::count());
        $this->assertSame(3, AuditLog::whereIn('action', ['ticket.commented', 'ticket.internal_note'])->count());

        $this->wf()->resolve($ticket, $tech, 'Replaced the motherboard');
        $this->wf()->close($ticket, $owner);
        $this->assertSame(TicketStatus::CLOSED, $ticket->fresh()->status);
    }
}
