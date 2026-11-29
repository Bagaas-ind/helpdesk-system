<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Events\TicketCommentAdded;
use App\Events\TicketCreated;
use App\Events\TicketStatusChanged;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The single place where tickets are created and where their status changes.
 * Every transition: validated against TicketStatus::allowedTransitions(), executed inside a
 * transaction on a row-locked ticket, recorded in status history + activity + audit log.
 * Authorization of WHO may act is enforced by TicketPolicy in controllers AND re-checked here
 * (defence in depth), so the service is safe even if called from another entry point.
 * EVERY public mutating method first re-reads the acting user from the database (freshActor): it must
 * exist and be active, and only that fresh model (current role/identity) is used for every later check,
 * for history/audit rows and for events. An object that went stale (deactivated, demoted, promoted) can
 * therefore never keep old privileges. Where the policy rule has no extra status condition the policy is
 * called directly (create, updatePriority, view/comment/addInternalNote); status-dependent rules keep
 * the service's own transition errors but mirror the policy's role/ownership conditions.
 * ORDER OF CHECKS in every method that takes user input (resolve, reopen, addComment): fresh actor -> lock ticket ->
 * authorization (role + ownership/assignment) -> input validation -> status/transition validation -> writes.
 * Authorization therefore always wins over validation: a caller without authority gets 403, never a validation hint.
 */
class TicketWorkflowService
{
    public function __construct(
        private TicketReferenceGenerator $references,
        private AuditLogger $audit,
        private AttachmentService $attachments,
    ) {}

    /**
     * @param  array{subject:string, description:string, category_id:int, priority:string}  $data
     * @param  array<int, UploadedFile>  $files  stored atomically with the ticket: if any file fails, no ticket is created
     */
    public function create(User $employee, array $data, array $files = []): Ticket
    {
        $employee = $this->freshActor($employee);
        if (! Gate::forUser($employee)->allows('create', Ticket::class)) { // TicketPolicy::create = employee
            $this->deny();
        }

        if (! $employee->tenant_id || ! \App\Models\TicketCategory::whereKey($data['category_id'])->where('tenant_id', $employee->tenant_id)->exists()) {
            throw ValidationException::withMessages(['category_id' => __('messages.errors.invalid_category')]);
        }

        $priority = TicketPriority::tryFrom($data['priority'] ?? '') ?? TicketPriority::MEDIUM;
        if (! in_array($priority, TicketPriority::employeeSelectable(), true)) {
            $priority = TicketPriority::MEDIUM;
        }

        $staged = [];
        try {
            $ticket = DB::transaction(function () use ($employee, $data, $priority, $files, &$staged) {
                $ticket = new Ticket(['subject' => $data['subject'], 'description' => $data['description'], 'category_id' => $data['category_id']]);
                $ticket->forceFill([
                    'reference' => $this->references->next(),
                    'tenant_id' => $employee->tenant_id,
                    'user_id' => $employee->id,
                    'priority' => $priority,
                    'status' => TicketStatus::OPEN,
                ])->save();

                $this->history($ticket, $employee, null, TicketStatus::OPEN);
                $this->activity($ticket, $employee, 'ticket.created', ['priority' => $priority->value]);
                $this->audit->log('ticket.created', $employee, $ticket, ['reference' => $ticket->reference]);

                if ($files !== []) {
                    $staged = $this->attachments->stage($ticket, $employee, $files);
                    $this->attachments->persistStaged($ticket, $employee, $staged);
                }

                return $ticket;
            });
        } catch (Throwable $e) {
            $this->attachments->discard($staged); // rows were rolled back; remove the files too
            throw $e;
        }

        TicketCreated::dispatch($ticket);

        return $ticket;
    }

    /** Admin assigns (or re-assigns) a technician. OPEN/REOPENED -> ASSIGNED; IN_PROGRESS just changes assignee. */
    public function assign(Ticket $ticket, User $technician, User $actor): Ticket
    {
        $actor = $this->freshActor($actor);
        if (! $actor->isAdmin()) {
            $this->deny();
        }
        // Target technician is also judged on current database state (role + active), never on the passed object.
        $technician = $technician->exists ? User::query()->find($technician->getKey()) : null;
        if (! $technician || ! $technician->isTechnician() || ! $technician->is_active || $technician->tenant_id !== $actor->tenant_id) {
            throw ValidationException::withMessages(['technician_id' => __('messages.errors.invalid_assignment')]);
        }

        [$t, $from] = DB::transaction(function () use ($ticket, $technician, $actor) {
            $t = $this->lock($ticket);
            if ($t->tenant_id !== $actor->tenant_id) { $this->deny(); }
            if (! in_array($t->status, [TicketStatus::OPEN, TicketStatus::ASSIGNED, TicketStatus::REOPENED, TicketStatus::IN_PROGRESS], true)) {
                $this->invalid();
            }
            $from = $t->status;
            $previous = $t->assigned_to_id;

            $t->forceFill(['assigned_to_id' => $technician->id, 'assigned_at' => now()]);
            $to = $from === TicketStatus::IN_PROGRESS ? TicketStatus::IN_PROGRESS : TicketStatus::ASSIGNED;
            if ($from !== $to) {
                $this->applyStatus($t, $to);
            }
            $this->persist($t);

            if ($from !== $to) {
                $this->history($t, $actor, $from, $to, null);
            }
            $this->activity($t, $actor, 'ticket.assigned', ['technician_id' => $technician->id, 'previous_technician_id' => $previous]);
            $this->audit->log('ticket.assigned', $actor, $t, ['technician_id' => $technician->id, 'previous_technician_id' => $previous]);

            return [$t, $from];
        });

        TicketStatusChanged::dispatch($t, $from, $t->status, $actor, ['assigned' => true]);

        return $t;
    }

    /** Assigned technician starts or resumes an ASSIGNED/REOPENED ticket. ASSIGNED|REOPENED -> IN_PROGRESS. */
    public function startWork(Ticket $ticket, User $actor): Ticket
    {
        $actor = $this->freshActor($actor);

        [$t, $from] = DB::transaction(function () use ($ticket, $actor) {
            $t = $this->lock($ticket);
            $this->assertAssignedTechnician($actor, $t);
            $this->guardTransition($t, TicketStatus::IN_PROGRESS);
            $from = $t->status;
            $this->applyStatus($t, TicketStatus::IN_PROGRESS);
            $this->persist($t);
            $this->history($t, $actor, $from, TicketStatus::IN_PROGRESS);
            $this->activity($t, $actor, 'ticket.work_started');
            $this->audit->log('ticket.work_started', $actor, $t);

            return [$t, $from];
        });

        TicketStatusChanged::dispatch($t, $from, $t->status, $actor);

        return $t;
    }

    /** Assigned technician resolves with mandatory resolution notes. IN_PROGRESS -> RESOLVED. */
    public function resolve(Ticket $ticket, User $actor, string $notes): Ticket
    {
        // Order: fresh actor -> lock ticket -> authorize (role + assignment) -> validate input -> validate transition -> write.
        // An unauthorized caller always gets 403 and never learns anything from input validation.
        $actor = $this->freshActor($actor);

        [$t, $from] = DB::transaction(function () use ($ticket, $actor, $notes) {
            $t = $this->lock($ticket);
            $this->assertAssignedTechnician($actor, $t);
            $notes = trim($notes);
            if ($notes === '') {
                throw ValidationException::withMessages(['resolution_notes' => __('messages.errors.resolution_required')]);
            }
            $this->guardTransition($t, TicketStatus::RESOLVED);
            $from = $t->status;
            $this->applyStatus($t, TicketStatus::RESOLVED);
            $this->persist($t->forceFill(['resolution_notes' => $notes, 'resolved_at' => now(), 'closed_at' => null]));
            $this->history($t, $actor, $from, TicketStatus::RESOLVED, $notes);
            $this->activity($t, $actor, 'ticket.resolved');
            $this->audit->log('ticket.resolved', $actor, $t);

            return [$t, $from];
        });

        TicketStatusChanged::dispatch($t, $from, $t->status, $actor);

        return $t;
    }

    /** Owner (employee) confirms the resolution. RESOLVED -> CLOSED. Admin may close on the owner's behalf with a note. */
    public function close(Ticket $ticket, User $actor, ?string $note = null): Ticket
    {
        $actor = $this->freshActor($actor);

        [$t, $from] = DB::transaction(function () use ($ticket, $actor, $note) {
            $t = $this->lock($ticket);
            $isOwner = $this->assertOwnerOrAdmin($actor, $t);
            if ($actor->isAdmin() && ! $isOwner && trim((string) $note) === '') {
                throw ValidationException::withMessages(['note' => __('messages.errors.note_required')]);
            }
            $this->guardTransition($t, TicketStatus::CLOSED);
            $from = $t->status;
            $this->applyStatus($t, TicketStatus::CLOSED);
            $this->persist($t->forceFill(['closed_at' => now()]));
            $this->history($t, $actor, $from, TicketStatus::CLOSED, $note);
            $this->activity($t, $actor, 'ticket.closed', ['by_admin' => $actor->isAdmin() && ! $isOwner]);
            $this->audit->log('ticket.closed', $actor, $t, ['by_admin' => $actor->isAdmin() && ! $isOwner]);

            return [$t, $from];
        });

        TicketStatusChanged::dispatch($t, $from, $t->status, $actor);

        return $t;
    }

    /** Owner requests reopening with a mandatory reason. RESOLVED|CLOSED -> REOPENED. The previous technician is kept. */
    public function reopen(Ticket $ticket, User $actor, string $reason): Ticket
    {
        // Order: fresh actor -> lock ticket -> authorize (owner / admin) -> validate input -> validate transition -> write.
        $actor = $this->freshActor($actor);

        [$t, $from, $reason] = DB::transaction(function () use ($ticket, $actor, $reason) {
            $t = $this->lock($ticket);
            $this->assertOwnerOrAdmin($actor, $t);
            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => __('messages.errors.reason_required')]);
            }
            $this->guardTransition($t, TicketStatus::REOPENED);
            $from = $t->status;
            $this->applyStatus($t, TicketStatus::REOPENED);
            $this->persist($t->forceFill(['resolved_at' => null, 'closed_at' => null, 'reopen_count' => $t->reopen_count + 1]));
            $this->history($t, $actor, $from, TicketStatus::REOPENED, $reason);
            $this->activity($t, $actor, 'ticket.reopened', ['reason' => $reason]);
            $this->audit->log('ticket.reopened', $actor, $t, ['reason' => $reason]);

            return [$t, $from, $reason];
        });

        TicketStatusChanged::dispatch($t, $from, $t->status, $actor, ['reason' => $reason]);

        return $t;
    }

    public function changePriority(Ticket $ticket, TicketPriority $priority, User $actor): Ticket
    {
        $actor = $this->freshActor($actor);

        return DB::transaction(function () use ($ticket, $priority, $actor) {
            $t = $this->lock($ticket);
            if (! Gate::forUser($actor)->allows('updatePriority', $t)) { // TicketPolicy::updatePriority = admin
                $this->deny();
            }
            $old = $t->priority;
            if ($old === $priority) {
                return $t;
            }
            $this->persist($t->forceFill(['priority' => $priority]));
            $this->activity($t, $actor, 'ticket.priority_changed', ['from' => $old->value, 'to' => $priority->value]);
            $this->audit->log('ticket.priority_changed', $actor, $t, ['from' => $old->value, 'to' => $priority->value]);

            return $t;
        });
    }

    /**
     * Adds a public comment or an internal note, optionally with attachments, as ONE unit of work.
     * Order: lock ticket -> fresh actor -> may view -> may comment / add internal note -> ticket not CLOSED
     * -> validate body -> write comment, attachments, activity and audit as one unit.
     * Authorization is evaluated with TicketPolicy (view / comment / addInternalNote) against the
     * freshly locked ticket and the freshly loaded actor, so it cannot be bypassed by calling the
     * service directly or with stale models, and an unauthorized caller gets 403 before any input
     * validation. The fresh actor (never the passed-in object) is the author of the comment, the
     * attachment uploader, the activity/audit actor and the event author. If anything fails
     * (including a file write), the comment, its attachment rows, activity and audit entries are all
     * rolled back and written files are removed.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function addComment(Ticket $ticket, User $author, string $body, bool $internal = false, array $files = []): TicketComment
    {
        $staged = [];
        try {
            [$t, $comment, $actor] = DB::transaction(function () use ($ticket, $author, $body, $internal, $files, &$staged) {
                $t = $this->lock($ticket);
                // Decided on the locked row + freshly loaded actor, BEFORE input validation and BEFORE any file is written.
                $actor = $this->freshActor($author);
                $this->authorizeComment($t, $actor, $internal);

                $body = trim($body);
                if ($body === '') {
                    throw ValidationException::withMessages(['body' => __('validation.required', ['attribute' => __('validation.attributes.body')])]);
                }

                $comment = new TicketComment(['body' => $body]);
                $comment->forceFill(['ticket_id' => $t->id, 'user_id' => $actor->id, 'is_internal_note' => $internal])->save();

                if ($files !== []) {
                    $staged = $this->attachments->stage($t, $actor, $files);
                    $this->attachments->persistStaged($t, $actor, $staged, $comment, $internal);
                }

                $this->activity($t, $actor, $internal ? 'ticket.internal_note' : 'ticket.commented');
                $this->audit->log($internal ? 'ticket.internal_note' : 'ticket.commented', $actor, $t, ['comment_id' => $comment->id]);

                return [$t, $comment, $actor];
            });
        } catch (Throwable $e) {
            $this->attachments->discard($staged);
            throw $e;
        }

        TicketCommentAdded::dispatch($t, $comment, $actor);

        return $comment;
    }

    /* ---------------------------------------------------------------- helpers */

    /** Re-reads the actor from the database: must exist and be active. Returns the fresh model (current role). */
    private function freshActor(User $actor): User
    {
        $fresh = $actor->exists ? User::query()->find($actor->getKey()) : null;
        if (! $fresh || ! $fresh->is_active) {
            $this->deny();
        }

        return $fresh;
    }

    /** Assigned, active technician (policy: startWork / resolve). $actor must already be a fresh model. */
    private function assertAssignedTechnician(User $actor, Ticket $t): void
    {
        if (! $actor->tenant_id || $t->tenant_id !== $actor->tenant_id || ! $actor->isTechnician() || $t->assigned_to_id !== $actor->id) {
            $this->deny();
        }
    }

    /** Ticket owner (employee) or admin (policy: confirm / reopen). Returns true when acting as the owner. */
    private function assertOwnerOrAdmin(User $actor, Ticket $t): bool
    {
        $isOwner = $actor->isEmployee() && $t->user_id === $actor->id;
        if (! $actor->tenant_id || $t->tenant_id !== $actor->tenant_id) { $this->deny(); }
        if (! ($isOwner || $actor->isAdmin())) {
            $this->deny();
        }

        return $isOwner;
    }

    /**
     * Mirrors TicketPolicy, in this order (the first failure wins):
     *  1. may the actor view the ticket (owner / assigned technician / admin)?            -> 403
     *  2. internal notes are staff-only (the role part of TicketPolicy::addInternalNote)  -> 403
     *  3. a CLOSED ticket accepts no comments (kept as the existing validation error)     -> 422
     *  4. final, authoritative TicketPolicy::comment / addInternalNote check              -> 403
     * Steps 1-2 run before the CLOSED check so that an actor with no authority gets 403 and not a state hint.
     * TicketPolicy::comment / addInternalNote also contain the "not CLOSED" condition, which is why step 3 must
     * come before step 4 (otherwise authorized users would get 403 instead of the existing closed-ticket error).
     */
    private function authorizeComment(Ticket $t, User $actor, bool $internal): void
    {
        $gate = Gate::forUser($actor);
        if (! $gate->allows('view', $t)) {
            $this->deny();
        }
        if ($internal && ! $actor->isStaff()) {
            $this->deny();
        }
        if ($t->status === TicketStatus::CLOSED) {
            throw ValidationException::withMessages(['body' => __('messages.errors.ticket_closed')]);
        }
        if (! $gate->allows($internal ? 'addInternalNote' : 'comment', $t)) {
            $this->deny();
        }
    }

    private function lock(Ticket $ticket): Ticket
    {
        return Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
    }

    private function guardTransition(Ticket $t, TicketStatus $to): void
    {
        if (! $t->status->canTransitionTo($to)) {
            $this->invalid();
        }
    }

    /** Saves a ticket with the status guard lifted – only reachable from validated workflow methods. */
    private function persist(Ticket $t): void
    {
        Ticket::withStatusChangesAllowed(fn () => $t->save());
    }

    private function applyStatus(Ticket $t, TicketStatus $to): void
    {
        $t->status = $to; // guarded by Ticket::updating hook – caller must be inside withStatusChangesAllowed()
    }

    private function history(Ticket $t, ?User $actor, ?TicketStatus $from, TicketStatus $to, ?string $note = null): void
    {
        $t->statusHistories()->create([
            'actor_id' => $actor?->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private function activity(Ticket $t, User $actor, string $action, array $metadata = []): void
    {
        $t->activities()->create([
            'actor_id' => $actor->id,
            'action' => $action,
            'metadata' => $metadata ?: null,
            'ip_address' => request()?->ip(),
            'user_agent' => mb_substr((string) request()?->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }

    private function deny(): never
    {
        abort(403, __('messages.errors.forbidden'));
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['status' => __('messages.errors.invalid_transition')]);
    }
}
