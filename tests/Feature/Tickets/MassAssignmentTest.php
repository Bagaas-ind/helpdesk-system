<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_cannot_inject_protected_ticket_fields_on_create(): void
    {
        $emp = $this->employee();
        $victim = $this->employee();
        $tech = $this->technician();

        $this->actingAs($emp)->post('/tickets', [
            'subject' => 'Hack', 'description' => 'Trying to cheat', 'category_id' => $this->category()->id, 'priority' => 'high',
            'status' => 'closed', 'user_id' => $victim->id, 'assigned_to_id' => $tech->id, 'reference' => 'HD-1999-000001',
            'resolution_notes' => 'done', 'resolved_at' => now()->toDateTimeString(), 'id' => 999,
        ])->assertRedirect();

        $t = Ticket::where('subject', 'Hack')->firstOrFail();
        $this->assertSame(TicketStatus::OPEN, $t->status);
        $this->assertSame($emp->id, $t->user_id);
        $this->assertNull($t->assigned_to_id);
        $this->assertNull($t->resolution_notes);
        $this->assertNull($t->resolved_at);
        $this->assertNotSame('HD-1999-000001', $t->reference);
        $this->assertNotSame(999, $t->id);
    }

    public function test_employee_cannot_pick_critical_priority(): void
    {
        $this->actingAs($this->employee())->post('/tickets', ['subject' => 'x', 'description' => 'y', 'category_id' => $this->category()->id, 'priority' => 'critical'])
            ->assertSessionHasErrors('priority');
    }

    public function test_inactive_category_cannot_be_used(): void
    {
        $cat = $this->category();
        $cat->update(['is_active' => false]);
        $this->actingAs($this->employee())->post('/tickets', ['subject' => 'x', 'description' => 'y', 'category_id' => $cat->id, 'priority' => 'low'])->assertSessionHasErrors('category_id');
    }

    public function test_only_employees_can_create_tickets(): void
    {
        foreach ([$this->admin(), $this->technician()] as $u) {
            $this->actingAs($u)->get('/tickets/create')->assertForbidden();
            $this->actingAs($u)->post('/tickets', ['subject' => 'x', 'description' => 'y', 'category_id' => $this->category()->id, 'priority' => 'low'])->assertForbidden();
        }
    }

    public function test_status_cannot_be_changed_with_ordinary_model_updates(): void
    {
        $ticket = $this->makeTicket();
        $ticket->update(['status' => 'closed', 'priority' => 'critical', 'assigned_to_id' => 1, 'user_id' => 999]); // mass assignment ignores all of these
        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::OPEN, $fresh->status);
        $this->assertSame(TicketPriority::MEDIUM, $fresh->priority);
        $this->assertNull($fresh->assigned_to_id);

        $this->expectException(\LogicException::class);
        $ticket->forceFill(['status' => TicketStatus::CLOSED])->save(); // even a deliberate bypass is blocked at model level
    }

    public function test_user_role_and_flags_are_not_mass_assignable(): void
    {
        $u = new User(['name' => 'X', 'email' => 'x@e.test', 'password' => 'secret', 'role' => 'admin', 'is_active' => false, 'email_verified_at' => now(), 'google_id' => 'abc']);
        $this->assertNull($u->role);
        $this->assertNull($u->email_verified_at);
        $this->assertNull($u->google_id);
    }

    public function test_profile_update_cannot_change_role_or_email(): void
    {
        $emp = $this->employee(['email' => 'keep@example.test']);
        $this->actingAs($emp)->put('/profile', ['name' => 'New Name', 'locale' => 'en', 'role' => 'admin', 'email' => 'evil@example.test', 'is_active' => 0])->assertSessionHasNoErrors();
        $fresh = $emp->fresh();
        $this->assertSame('New Name', $fresh->name);
        $this->assertSame('employee', $fresh->role->value);
        $this->assertSame('keep@example.test', $fresh->email);
        $this->assertTrue($fresh->is_active);
    }

    public function test_priority_change_is_admin_only(): void
    {
        $ticket = $this->makeTicket($emp = $this->employee());
        $this->actingAs($emp)->post("/tickets/{$ticket->id}/priority", ['priority' => 'critical'])->assertForbidden();
        $this->actingAs($this->technician())->post("/tickets/{$ticket->id}/priority", ['priority' => 'critical'])->assertForbidden();
        $this->actingAs($this->admin())->post("/tickets/{$ticket->id}/priority", ['priority' => 'critical'])->assertSessionHasNoErrors();
        $this->assertSame(TicketPriority::CRITICAL, $ticket->fresh()->priority);
        $this->actingAs($this->admin())->post("/tickets/{$ticket->id}/priority", ['priority' => 'bogus'])->assertSessionHasErrors('priority');
    }
}
