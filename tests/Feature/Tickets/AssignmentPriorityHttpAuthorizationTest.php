<?php

namespace Tests\Feature\Tickets;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** HTTP-level authorization ordering for assignment and priority FormRequests. */
class AssignmentPriorityHttpAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_gets_forbidden_before_invalid_assignment_input_is_validated(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->employee())
            ->post("/tickets/{$ticket->id}/assign", [])
            ->assertForbidden();
    }

    public function test_technician_gets_forbidden_before_invalid_assignment_input_is_validated(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->technician())
            ->post("/tickets/{$ticket->id}/assign", ['technician_id' => 999999])
            ->assertForbidden();
    }

    public function test_employee_and_technician_get_forbidden_before_invalid_priority_is_validated(): void
    {
        $ticket = $this->makeTicket();

        foreach ([$this->employee(), $this->technician()] as $actor) {
            $this->actingAs($actor)
                ->post("/tickets/{$ticket->id}/priority", ['priority' => 'not-a-priority'])
                ->assertForbidden();
        }
    }

    public function test_active_admin_gets_validation_error_for_invalid_assignment_and_priority_input(): void
    {
        $ticket = $this->makeTicket();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/assign", ['technician_id' => 999999])
            ->assertSessionHasErrors('technician_id');

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/priority", ['priority' => 'not-a-priority'])
            ->assertSessionHasErrors('priority');
    }

    public function test_active_admin_can_assign_and_change_priority(): void
    {
        $ticket = $this->makeTicket();
        $admin = $this->admin();
        $technician = $this->technician();

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/assign", ['technician_id' => $technician->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/priority", ['priority' => 'critical'])
            ->assertSessionHasNoErrors();

        $this->assertSame($technician->id, $ticket->fresh()->assigned_to_id);
        $this->assertSame('critical', $ticket->fresh()->priority->value);
    }

    public function test_stale_admin_session_is_denied_after_database_demotion(): void
    {
        $ticket = $this->makeTicket();
        $admin = $this->admin();
        User::query()->whereKey($admin->id)->update(['role' => UserRole::EMPLOYEE->value]);

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/assign", [])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/priority", ['priority' => 'invalid'])
            ->assertForbidden();
    }

    public function test_inactive_admin_is_denied_before_validation(): void
    {
        $ticket = $this->makeTicket();
        $admin = $this->admin();
        User::query()->whereKey($admin->id)->update(['is_active' => false]);

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/assign", [])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/priority", ['priority' => 'invalid'])
            ->assertForbidden();
    }
}
