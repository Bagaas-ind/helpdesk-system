<?php

namespace Tests\Feature\Tickets;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_sees_only_own_tickets_in_listing(): void
    {
        $alice = $this->employee();
        $bob = $this->employee();
        $mine = $this->makeTicket($alice, ['subject' => 'Alice laptop']);
        $theirs = $this->makeTicket($bob, ['subject' => 'Bob monitor']);

        $this->actingAs($alice)->get('/tickets')->assertOk()->assertSee('Alice laptop')->assertDontSee('Bob monitor');
        $this->actingAs($alice)->get('/tickets?q=Bob')->assertDontSee('Bob monitor');
    }

    public function test_employee_cannot_open_another_employees_ticket_idor(): void
    {
        $theirs = $this->makeTicket($this->employee());
        $this->actingAs($this->employee())->get("/tickets/{$theirs->id}")->assertForbidden();
    }

    public function test_employee_cannot_act_on_another_employees_ticket(): void
    {
        $other = $this->employee();
        [$ticket, , ] = $this->resolvedTicket();
        $this->actingAs($other);
        $this->post("/tickets/{$ticket->id}/close")->assertForbidden();
        $this->post("/tickets/{$ticket->id}/reopen", ['reason' => 'because'])->assertForbidden();
        $this->post("/tickets/{$ticket->id}/comments", ['body' => 'hi'])->assertForbidden();
        $this->assertSame('resolved', $ticket->fresh()->status->value);
    }

    public function test_technician_sees_only_assigned_tickets(): void
    {
        [$ticket, , $tech] = $this->assignedTicket();
        $unassigned = $this->makeTicket(null, ['subject' => 'Unassigned secret']);
        $otherTech = $this->technician();

        $this->actingAs($tech)->get('/tickets')->assertOk()->assertSee($ticket->reference)->assertDontSee('Unassigned secret');
        $this->actingAs($tech)->get("/tickets/{$unassigned->id}")->assertForbidden();
        $this->actingAs($otherTech)->get("/tickets/{$ticket->id}")->assertForbidden();
    }

    public function test_admin_sees_all_tickets(): void
    {
        $a = $this->makeTicket(null, ['subject' => 'AAA one']);
        $b = $this->makeTicket(null, ['subject' => 'BBB two']);
        $this->actingAs($this->admin())->get('/tickets')->assertSee('AAA one')->assertSee('BBB two');
        $this->actingAs($this->admin())->get("/tickets/{$a->id}")->assertOk();
    }

    public function test_filters_cannot_widen_visibility(): void
    {
        $alice = $this->employee();
        $bob = $this->employee();
        $this->makeTicket($bob, ['subject' => 'Bob only']);
        $this->actingAs($alice)->get('/tickets?reporter_id='.$bob->id.'&technician_id=none')->assertDontSee('Bob only');
    }

    public function test_filtering_search_and_pagination(): void
    {
        $emp = $this->employee();
        $cat = $this->category();
        for ($i = 1; $i <= 20; $i++) {
            $this->makeTicket($emp, ['subject' => "Bulk ticket {$i}", 'category_id' => $cat->id]);
        }
        $special = $this->makeTicket($emp, ['subject' => 'Needle subject 100% real', 'priority' => 'high']);

        $this->actingAs($emp)->get('/tickets')->assertOk()->assertSee('Bulk ticket 20')->assertDontSee('Bulk ticket 1<');
        $this->assertCount(15, $this->actingAs($emp)->get('/tickets')->viewData('tickets'));
        $this->assertCount(6, $this->actingAs($emp)->get('/tickets?page=2')->viewData('tickets'));
        $this->actingAs($emp)->get('/tickets?q=Needle')->assertSee('Needle subject');
        $this->assertCount(1, $this->actingAs($emp)->get('/tickets?q='.urlencode('100%'))->viewData('tickets'));
        // a bare '%' must be treated literally (escaped), so it only matches the ticket containing a literal percent sign
        $this->assertCount(1, $this->actingAs($emp)->get('/tickets?q='.urlencode('%'))->viewData('tickets'));
        $this->assertCount(1, $this->actingAs($emp)->get('/tickets?priority=high')->viewData('tickets'));
        $this->assertCount(0, $this->actingAs($emp)->get('/tickets?status=closed')->viewData('tickets'));
        $this->assertSame(21, $this->actingAs($emp)->get('/tickets?status=open&per=999')->viewData('tickets')->total(), 'page size cannot be overridden by the client');
    }

    public function test_dashboard_renders_for_each_role_with_scoped_numbers(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $this->makeTicket(); // someone else's, unassigned

        $this->actingAs($this->admin())->get('/dashboard')->assertOk()->assertViewHas('stats', fn ($s) => $s['total'] === 2 && $s['unassigned'] === 1);
        $this->actingAs($tech)->get('/dashboard')->assertOk()->assertViewHas('stats', fn ($s) => $s['total'] === 1);
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertViewHas('stats', fn ($s) => $s['total'] === 1);
    }
}
