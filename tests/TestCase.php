<?php

namespace Tests;

use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected int $tenantId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenantId = Tenant::factory()->create()->id;
    }

    protected function admin(array $attrs = []): User
    {
        return User::factory()->admin()->create(array_merge(['tenant_id' => $this->tenantId], $attrs));
    }

    protected function technician(array $attrs = []): User
    {
        return User::factory()->technician()->create(array_merge(['tenant_id' => $this->tenantId], $attrs));
    }

    protected function employee(array $attrs = []): User
    {
        return User::factory()->employee()->create(array_merge(['tenant_id' => $this->tenantId], $attrs));
    }

    protected function category(): TicketCategory
    {
        return TicketCategory::factory()->create(['tenant_id' => $this->tenantId]);
    }

    /** Creates a ticket through the real workflow (reference, history, audit all produced). */
    protected function makeTicket(?User $owner = null, array $overrides = []): Ticket
    {
        $owner ??= $this->employee();

        return app(TicketWorkflowService::class)->create($owner, $overrides + [
            'subject' => 'Printer is broken',
            'description' => 'It will not print anything at all.',
            'category_id' => $this->category()->id,
            'priority' => 'medium',
        ]);
    }

    protected function assignedTicket(?User $owner = null, ?User $tech = null): array
    {
        $owner ??= $this->employee();
        $tech ??= $this->technician();
        $ticket = $this->makeTicket($owner);
        app(TicketWorkflowService::class)->assign($ticket, $tech, $this->admin());
        app(TicketWorkflowService::class)->startWork($ticket->fresh(), $tech);

        return [$ticket->fresh(), $owner, $tech];
    }

    protected function resolvedTicket(): array
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        app(TicketWorkflowService::class)->resolve($ticket, $tech, 'Replaced the toner cartridge and tested.');

        return [$ticket->fresh(), $owner, $tech];
    }

    protected function seedSettings(array $over = []): void
    {
        foreach (array_merge(Setting::DEFAULTS, $over) as $k => $v) {
            Setting::put($k, $v);
        }
    }
}
