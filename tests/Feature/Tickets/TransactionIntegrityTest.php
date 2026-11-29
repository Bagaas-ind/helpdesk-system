<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Events\TicketCommentAdded;
use App\Events\TicketStatusChanged;
use App\Models\AuditLog;
use App\Models\TicketActivity;
use App\Models\TicketComment;
use App\Models\TicketStatusHistory;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

/**
 * Multi-row operations are all-or-nothing: if the LAST write fails, none of the earlier writes
 * of the same operation may remain, and no domain event / notification may be emitted.
 */
class TransactionIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        AuditLog::flushEventListeners();
        TicketStatusHistory::flushEventListeners();
        TicketActivity::flushEventListeners();
        parent::tearDown();
    }

    private function wf(): TicketWorkflowService
    {
        return app(TicketWorkflowService::class);
    }

    private function failAuditFor(string $action): void
    {
        AuditLog::creating(function (AuditLog $log) use ($action) {
            if ($log->action === $action) {
                throw new RuntimeException('audit store unavailable');
            }
        });
    }

    public function test_assignment_is_not_half_saved_when_the_audit_write_fails(): void
    {
        $ticket = $this->makeTicket();
        $tech = $this->technician();
        $admin = $this->admin();
        $historyBefore = TicketStatusHistory::where('ticket_id', $ticket->id)->count();
        Event::fake([TicketStatusChanged::class]);
        $this->failAuditFor('ticket.assigned');

        try {
            $this->wf()->assign($ticket, $tech, $admin);
            $this->fail('Expected the audit failure to propagate.');
        } catch (RuntimeException) {
            // expected
        }

        $fresh = $ticket->fresh();
        $this->assertNull($fresh->assigned_to_id);
        $this->assertNull($fresh->assigned_at);
        $this->assertSame(TicketStatus::OPEN, $fresh->status);
        $this->assertSame($historyBefore, TicketStatusHistory::where('ticket_id', $ticket->id)->count());
        $this->assertSame(0, TicketActivity::where('ticket_id', $ticket->id)->where('action', 'ticket.assigned')->count());
        Event::assertNotDispatched(TicketStatusChanged::class);
    }

    public function test_status_change_and_history_stay_consistent_when_history_write_fails(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $historyBefore = TicketStatusHistory::where('ticket_id', $ticket->id)->count();
        TicketStatusHistory::creating(fn () => throw new RuntimeException('history table unavailable'));

        try {
            $this->wf()->resolve($ticket, $tech, 'Replaced the toner.');
            $this->fail('Expected failure.');
        } catch (RuntimeException) {
            // expected
        }

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::IN_PROGRESS, $fresh->status, 'status must not change without its history row');
        $this->assertNull($fresh->resolution_notes);
        $this->assertNull($fresh->resolved_at);
        $this->assertSame($historyBefore, TicketStatusHistory::where('ticket_id', $ticket->id)->count());
        $this->assertSame(0, AuditLog::where('action', 'ticket.resolved')->count());
    }

    public function test_status_change_is_rolled_back_when_the_audit_write_fails(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $this->failAuditFor('ticket.closed');

        try {
            $this->wf()->close($ticket, $owner);
            $this->fail('Expected failure.');
        } catch (RuntimeException) {
            // expected
        }

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::RESOLVED, $fresh->status);
        $this->assertNull($fresh->closed_at);
        $this->assertSame(0, TicketStatusHistory::where('ticket_id', $ticket->id)->where('to_status', TicketStatus::CLOSED->value)->count());
    }

    public function test_reopen_does_not_bump_the_counter_when_it_fails_midway(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $this->failAuditFor('ticket.reopened');

        try {
            $this->wf()->reopen($ticket, $owner, 'still broken');
            $this->fail('Expected failure.');
        } catch (RuntimeException) {
            // expected
        }

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::RESOLVED, $fresh->status);
        $this->assertSame(0, (int) $fresh->reopen_count);
        $this->assertNotNull($fresh->resolved_at, 'resolution data must survive a failed reopen');
    }

    public function test_comment_and_audit_log_never_disagree(): void
    {
        [$ticket, $owner] = $this->assignedTicket();
        Event::fake([TicketCommentAdded::class]);
        $this->failAuditFor('ticket.commented');

        try {
            $this->wf()->addComment($ticket, $owner, 'will not persist');
            $this->fail('Expected failure.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(0, TicketComment::count(), 'no comment without its audit entry');
        $this->assertSame(0, TicketActivity::where('ticket_id', $ticket->id)->where('action', 'ticket.commented')->count());
        Event::assertNotDispatched(TicketCommentAdded::class);
    }

    public function test_previously_saved_valid_data_survives_a_later_failure(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $this->wf()->addComment($ticket, $owner, 'first, valid comment');
        $this->failAuditFor('ticket.internal_note');

        try {
            $this->wf()->addComment($ticket, $tech, 'second fails', true);
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(1, TicketComment::count());
        $this->assertSame('first, valid comment', TicketComment::first()->body);
    }

    public function test_successful_operations_write_history_activity_and_audit_together(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();

        $this->wf()->resolve($ticket, $tech, 'Fixed.');

        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);
        $this->assertSame(1, TicketStatusHistory::where('ticket_id', $ticket->id)->where('to_status', TicketStatus::RESOLVED->value)->count());
        $this->assertSame(1, TicketActivity::where('ticket_id', $ticket->id)->where('action', 'ticket.resolved')->count());
        $this->assertSame(1, AuditLog::where('action', 'ticket.resolved')->count());
    }
}
