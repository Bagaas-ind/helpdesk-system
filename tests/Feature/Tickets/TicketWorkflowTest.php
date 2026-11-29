<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Services\TicketReferenceGenerator;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function wf(): TicketWorkflowService
    {
        return app(TicketWorkflowService::class);
    }

    public function test_full_lifecycle_open_to_closed_via_http(): void
    {
        $emp = $this->employee();
        $tech = $this->technician();
        $admin = $this->admin();
        $cat = $this->category();

        $this->actingAs($emp)->post('/tickets', ['subject' => 'VPN down', 'description' => 'Cannot connect', 'category_id' => $cat->id, 'priority' => 'high'])->assertRedirect();
        $ticket = Ticket::firstOrFail();
        $this->assertSame(TicketStatus::OPEN, $ticket->status);

        $this->actingAs($admin)->post("/tickets/{$ticket->id}/assign", ['technician_id' => $tech->id])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
        $this->assertSame($tech->id, $ticket->fresh()->assigned_to_id);

        $this->actingAs($tech)->post("/tickets/{$ticket->id}/resolve", ['resolution_notes' => 'Reset the VPN profile and tested.'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);
        $this->assertSame('Reset the VPN profile and tested.', $ticket->fresh()->resolution_notes);
        $this->assertNotNull($ticket->fresh()->resolved_at);

        $this->actingAs($emp)->post("/tickets/{$ticket->id}/close")->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::CLOSED, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->closed_at);

        // every transition recorded, in order
        $hist = $ticket->statusHistories()->reorder()->oldest('id')->get();
        $this->assertSame(['open', 'in_progress', 'resolved', 'closed'], $hist->map(fn ($h) => $h->to_status->value)->all());
        $this->assertSame([null, 'open', 'in_progress', 'resolved'], $hist->map(fn ($h) => $h->from_status?->value)->all());
        $this->assertSame([$emp->id, $admin->id, $tech->id, $emp->id], $hist->pluck('actor_id')->all());
        foreach (['ticket.created', 'ticket.assigned', 'ticket.resolved', 'ticket.closed'] as $a) {
            $this->assertTrue(AuditLog::where('action', $a)->exists(), "audit entry {$a}");
        }
    }

    public function test_reopen_cycle_back_to_in_progress(): void
    {
        [$ticket, $owner, $tech] = $this->resolvedTicket();

        $this->actingAs($owner)->post("/tickets/{$ticket->id}/reopen", ['reason' => 'Printer jammed again'])->assertSessionHasNoErrors();
        $t = $ticket->fresh();
        $this->assertSame(TicketStatus::REOPENED, $t->status);
        $this->assertSame(1, $t->reopen_count);
        $this->assertNull($t->resolved_at);
        $this->assertSame($tech->id, $t->assigned_to_id, 'previous technician is kept');

        $this->actingAs($tech)->post("/tickets/{$ticket->id}/start")->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
        $this->assertSame('Printer jammed again', $ticket->statusHistories()->where('to_status', 'reopened')->first()->note);
    }

    public function test_closed_ticket_can_be_reopened_by_owner(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $this->wf()->close($ticket, $owner);
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/reopen", ['reason' => 'Came back after a week'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::REOPENED, $ticket->fresh()->status);
    }

    public function test_reopen_requires_a_reason(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/reopen", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/reopen", ['reason' => '   '])->assertSessionHasErrors('reason');
        $this->assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);
        $this->expectException(ValidationException::class);
        $this->wf()->reopen($ticket, $owner, '   ');
    }

    public function test_resolution_notes_are_mandatory(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/resolve", ['resolution_notes' => ''])->assertSessionHasErrors('resolution_notes');
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/resolve", ['resolution_notes' => 'short'])->assertSessionHasErrors('resolution_notes');
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
        $this->expectException(ValidationException::class);
        $this->wf()->resolve($ticket, $tech, '   ');
    }

    public function test_every_invalid_transition_is_rejected_by_the_service(): void
    {
        $admin = $this->admin();
        $emp = $this->employee();
        $tech = $this->technician();

        // OPEN: cannot resolve / close / reopen
        $open = $this->makeTicket($emp);
        foreach ([fn () => $this->wf()->close($open, $emp), fn () => $this->wf()->reopen($open, $emp, 'why not')] as $try) {
            try {
                $try();
                $this->fail('expected rejection');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('status', $e->errors());
            }
        }
        $this->assertSame(TicketStatus::OPEN, $open->fresh()->status);

        // IN_PROGRESS: cannot be closed directly or reopened
        $this->wf()->assign($open, $tech, $admin);
        foreach ([fn () => $this->wf()->close($open->fresh(), $emp), fn () => $this->wf()->reopen($open->fresh(), $emp, 'nope nope')] as $try) {
            try {
                $try();
                $this->fail('expected rejection');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('status', $e->errors());
            }
        }

        // RESOLVED: cannot be resolved again or restarted
        $this->wf()->resolve($open->fresh(), $tech, 'Fixed the problem completely.');
        try {
            $this->wf()->resolve($open->fresh(), $tech, 'Fixed again maybe.');
            $this->fail('expected rejection');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // CLOSED: cannot be closed twice or re-assigned
        $this->wf()->close($open->fresh(), $emp);
        foreach ([fn () => $this->wf()->close($open->fresh(), $emp), fn () => $this->wf()->assign($open->fresh(), $tech, $admin)] as $try) {
            try {
                $try();
                $this->fail('expected rejection');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(TicketStatus::CLOSED, $open->fresh()->status);
    }

    public function test_transition_table_matches_the_specified_lifecycle(): void
    {
        $this->assertSame([TicketStatus::IN_PROGRESS], TicketStatus::OPEN->allowedTransitions());
        $this->assertSame([TicketStatus::RESOLVED], TicketStatus::IN_PROGRESS->allowedTransitions());
        $this->assertSame([TicketStatus::CLOSED, TicketStatus::REOPENED], TicketStatus::RESOLVED->allowedTransitions());
        $this->assertSame([TicketStatus::REOPENED], TicketStatus::CLOSED->allowedTransitions());
        $this->assertSame([TicketStatus::IN_PROGRESS], TicketStatus::REOPENED->allowedTransitions());
        $this->assertFalse(TicketStatus::OPEN->canTransitionTo(TicketStatus::CLOSED));
        $this->assertFalse(TicketStatus::CLOSED->canTransitionTo(TicketStatus::RESOLVED));
    }

    public function test_technician_can_only_work_on_their_own_assigned_tickets(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $other = $this->technician();
        $this->actingAs($other)->post("/tickets/{$ticket->id}/resolve", ['resolution_notes' => 'I will take this one.'])->assertForbidden();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/assign", ['technician_id' => $other->id])->assertForbidden();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/close")->assertForbidden();
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->wf()->resolve($ticket, $other, 'Bypassing the controller entirely.');
    }

    public function test_employee_and_technician_cannot_assign_only_admin_can(): void
    {
        $ticket = $this->makeTicket($emp = $this->employee());
        $tech = $this->technician();
        $this->actingAs($emp)->post("/tickets/{$ticket->id}/assign", ['technician_id' => $tech->id])->assertForbidden();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/assign", ['technician_id' => $tech->id])->assertForbidden();
        $this->actingAs($this->admin())->post("/tickets/{$ticket->id}/assign", ['technician_id' => $tech->id])->assertSessionHasNoErrors();
        $this->assertSame($tech->id, $ticket->fresh()->assigned_to_id);
    }

    public function test_cannot_assign_to_employee_admin_or_inactive_technician(): void
    {
        $ticket = $this->makeTicket();
        $admin = $this->admin();
        foreach ([$this->employee(), $this->admin(), $this->technician(['is_active' => false])] as $bad) {
            $this->actingAs($admin)->post("/tickets/{$ticket->id}/assign", ['technician_id' => $bad->id])->assertSessionHasErrors('technician_id');
        }
        $this->assertNull($ticket->fresh()->assigned_to_id);
        $this->assertSame(TicketStatus::OPEN, $ticket->fresh()->status);
    }

    public function test_admin_can_reassign_while_in_progress_without_changing_status(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $second = $this->technician();
        $this->actingAs($this->admin())->post("/tickets/{$ticket->id}/assign", ['technician_id' => $second->id])->assertSessionHasNoErrors();
        $this->assertSame($second->id, $ticket->fresh()->assigned_to_id);
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
        $this->assertSame(1, $ticket->statusHistories()->where('to_status', 'in_progress')->count());
        $this->actingAs($tech)->get("/tickets/{$ticket->id}")->assertForbidden(); // previous technician loses access
    }

    public function test_admin_can_close_on_behalf_only_with_a_note(): void
    {
        [$ticket] = $this->resolvedTicket();
        $admin = $this->admin();
        $this->actingAs($admin)->post("/tickets/{$ticket->id}/close", [])->assertSessionHasErrors('note');
        $this->actingAs($admin)->post("/tickets/{$ticket->id}/close", ['note' => 'Requester unreachable for 14 days'])->assertSessionHasNoErrors();
        $this->assertSame(TicketStatus::CLOSED, $ticket->fresh()->status);
    }

    public function test_references_are_unique_sequential_and_well_formed(): void
    {
        $gen = app(TicketReferenceGenerator::class);
        $refs = collect(range(1, 25))->map(fn () => $gen->next());
        $this->assertCount(25, $refs->unique());
        $this->assertMatchesRegularExpression('/^HD-\d{4}-\d{6}$/', $refs->first());
        $this->assertSame(sprintf('HD-%d-%06d', now()->year, 1), $refs->first());
        $this->assertSame(sprintf('HD-%d-%06d', now()->year, 25), $refs->last());
    }

    public function test_reference_column_has_a_unique_constraint_as_backstop(): void
    {
        $t = $this->makeTicket();
        $this->expectException(\Illuminate\Database\QueryException::class);
        Ticket::factory()->create(['reference' => $t->reference]);
    }

    public function test_tickets_created_through_workflow_get_distinct_references(): void
    {
        $emp = $this->employee();
        $refs = collect(range(1, 5))->map(fn () => $this->makeTicket($emp)->reference);
        $this->assertCount(5, $refs->unique());
    }

    public function test_ticket_history_survives_user_deactivation(): void
    {
        [$ticket, $owner, $tech] = $this->resolvedTicket();
        $tech->forceFill(['is_active' => false])->save();
        $owner->forceFill(['is_active' => false])->save();
        $this->assertCount(3, $ticket->fresh()->statusHistories);
        $this->assertSame($owner->id, $ticket->fresh()->user_id);
        $this->assertNotNull($ticket->fresh()->reporter);
    }

    public function test_deactivated_technician_cannot_act_even_if_still_assigned(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $tech->forceFill(['is_active' => false])->save();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/resolve", ['resolution_notes' => 'Trying while deactivated.'])->assertRedirect(route('login'));
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->wf()->resolve($ticket, $tech->fresh(), 'Direct service call while deactivated.');
    }
}
