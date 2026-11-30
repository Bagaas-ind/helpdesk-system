<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\ReportService;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_ticket_scope_and_reports_never_include_another_workspace(): void
    {
        $adminA = $this->admin();
        $employeeA = $this->employee();
        $ticketA = $this->makeTicket($employeeA);

        $tenantB = Tenant::factory()->create();
        $employeeB = User::factory()->employee()->create(['tenant_id' => $tenantB->id]);
        $categoryB = TicketCategory::factory()->create(['tenant_id' => $tenantB->id]);
        $ticketB = app(TicketWorkflowService::class)->create($employeeB, [
            'subject' => 'Private ticket from company B',
            'description' => 'This ticket must not appear in company A.',
            'category_id' => $categoryB->id,
            'priority' => 'medium',
        ]);

        $visibleIds = Ticket::query()->visibleTo($adminA)->pluck('id')->all();

        $this->assertContains($ticketA->id, $visibleIds);
        $this->assertNotContains($ticketB->id, $visibleIds);

        $summary = app(ReportService::class)->summary(now()->subDay(), now()->addDay(), $adminA->tenant_id);
        $this->assertSame(1, $summary['total']);
    }

    public function test_assignment_waits_for_technician_to_start_work(): void
    {
        $employee = $this->employee();
        $technician = $this->technician();
        $ticket = $this->makeTicket($employee);

        app(TicketWorkflowService::class)->assign($ticket, $technician, $this->admin());

        $this->assertSame('assigned', $ticket->fresh()->status->value);

        app(TicketWorkflowService::class)->startWork($ticket->fresh(), $technician);

        $this->assertSame('in_progress', $ticket->fresh()->status->value);
    }

    public function test_admin_cannot_open_another_workspace_ticket(): void
    {
        $adminA = $this->admin();
        $tenantB = Tenant::factory()->create();
        $employeeB = User::factory()->employee()->create(['tenant_id' => $tenantB->id]);
        $categoryB = TicketCategory::factory()->create(['tenant_id' => $tenantB->id]);
        $ticketB = app(TicketWorkflowService::class)->create($employeeB, [
            'subject' => 'Cross tenant access attempt',
            'description' => 'Must be denied.',
            'category_id' => $categoryB->id,
            'priority' => 'medium',
        ]);

        $this->actingAs($adminA)
            ->get(route('tickets.show', $ticketB))
            ->assertForbidden();
    }
}
