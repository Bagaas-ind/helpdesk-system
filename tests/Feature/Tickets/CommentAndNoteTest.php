<?php

namespace Tests\Feature\Tickets;

use App\Models\TicketComment;
use App\Notifications\TicketEventNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CommentAndNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_and_technician_can_exchange_public_comments(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => 'Any update?'])->assertSessionHasNoErrors();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/comments", ['body' => 'Working on it now.'])->assertSessionHasNoErrors();
        $this->assertSame(2, TicketComment::where('ticket_id', $ticket->id)->where('is_internal_note', false)->count());
        $this->actingAs($owner)->get("/tickets/{$ticket->id}")->assertSee('Working on it now.');
    }

    public function test_internal_notes_are_invisible_to_the_employee(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/comments", ['body' => 'SECRET root cause: bad PSU', 'is_internal' => '1'])->assertSessionHasNoErrors();

        $this->assertTrue(TicketComment::first()->is_internal_note);
        $this->actingAs($owner)->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee('SECRET root cause');
        $this->actingAs($tech)->get("/tickets/{$ticket->id}")->assertSee('SECRET root cause');
        $this->actingAs($this->admin())->get("/tickets/{$ticket->id}")->assertSee('SECRET root cause');
    }

    public function test_employee_cannot_post_internal_note_by_forging_the_flag(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => 'sneaky', 'is_internal' => '1'])->assertForbidden();
        $this->assertSame(0, TicketComment::count());
    }

    public function test_comment_body_is_required_and_html_is_escaped_on_output(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => '<script>alert(1)</script>'])->assertSessionHasNoErrors();
        $html = $this->actingAs($owner)->get("/tickets/{$ticket->id}")->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_closed_tickets_do_not_accept_comments(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        app(\App\Services\TicketWorkflowService::class)->close($ticket, $owner);
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => 'late reply'])->assertForbidden();
        $this->assertSame(0, TicketComment::count());
    }

    public function test_notifications_go_to_the_right_people_and_internal_notes_never_reach_the_employee(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $admin = $this->admin();
        Notification::fake();

        $this->actingAs($tech)->post("/tickets/{$ticket->id}/comments", ['body' => 'Public update'])->assertSessionHasNoErrors();
        Notification::assertSentTo($owner, TicketEventNotification::class, fn ($n) => $n->event === 'comment');
        Notification::assertNotSentTo($tech, TicketEventNotification::class); // never notify the author

        $this->actingAs($tech)->post("/tickets/{$ticket->id}/comments", ['body' => 'Private detail', 'is_internal' => '1']);
        Notification::assertNotSentTo($owner, TicketEventNotification::class, fn ($n) => $n->event === 'internal_note');
        Notification::assertSentTo($admin, TicketEventNotification::class, fn ($n) => $n->event === 'internal_note');
    }

    public function test_ticket_creation_notifies_admins_and_assignment_notifies_technician_and_employee(): void
    {
        $admin = $this->admin();
        $tech = $this->technician();
        $emp = $this->employee();
        Notification::fake();

        $ticket = $this->makeTicket($emp);
        Notification::assertSentTo($admin, TicketEventNotification::class, fn ($n) => $n->event === 'created');

        $this->actingAs($admin)->post("/tickets/{$ticket->id}/assign", ['technician_id' => $tech->id]);
        Notification::assertSentTo($tech, TicketEventNotification::class, fn ($n) => $n->event === 'assigned');
        Notification::assertSentTo($emp, TicketEventNotification::class, fn ($n) => $n->event === 'assigned_to_you');
    }

    public function test_in_app_notifications_are_stored_and_only_readable_by_their_owner(): void
    {
        $admin = $this->admin();
        $this->makeTicket(); // notifies admin (database channel)
        $n = $admin->notifications()->first();
        $this->assertNotNull($n);
        $this->assertArrayNotHasKey('password', $n->data);

        $this->actingAs($this->employee())->post("/notifications/{$n->id}/read")->assertNotFound(); // cannot touch someone else's
        $this->assertNull($n->fresh()->read_at);
        $this->actingAs($admin)->post("/notifications/{$n->id}/read")->assertRedirect();
        $this->assertNotNull($n->fresh()->read_at);
        $this->actingAs($admin)->get('/notifications')->assertOk();
    }
}
