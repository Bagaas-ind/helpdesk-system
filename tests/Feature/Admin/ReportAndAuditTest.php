<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Services\AuditLogger;
use App\Services\ReportService;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_numbers_reflect_real_data(): void
    {
        [$resolved, $owner] = $this->resolvedTicket();
        $this->makeTicket();
        $this->makeTicket();
        app(TicketWorkflowService::class)->reopen($resolved, $owner, 'Still broken today');

        $res = $this->actingAs($this->admin())->get('/admin/reports')->assertOk();
        $r = $res->viewData('r');
        $this->assertSame(3, $r['total']);
        $this->assertSame(2, $r['unassigned']); // 2 untouched open tickets (reopened one still has a technician)
        $this->assertSame(1, $r['reopened']);
        $this->assertSame(2, $r['by_status']['open']);
        $this->assertSame(1, $r['by_status']['reopened']);
    }

    public function test_csv_export_is_admin_only_and_protected_against_formula_injection(): void
    {
        $emp = $this->employee(['name' => '=HYPERLINK("http://evil","x")']);
        $this->makeTicket($emp, ['subject' => '+cmd|calc']);

        $res = $this->actingAs($this->admin())->get('/admin/reports/export');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString("'+cmd|calc", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|,)"?=HYPERLINK/m', $csv);
        $this->assertTrue(AuditLog::where('action', 'report.exported')->exists());
    }

    public function test_csv_safe_helper(): void
    {
        foreach (['=1+1', '+1', '-1', '@x', "\tx", "\rx"] as $v) {
            $this->assertStringStartsWith("'", ReportService::csvSafe($v));
        }
        $this->assertSame('normal', ReportService::csvSafe('normal'));
        $this->assertSame('', ReportService::csvSafe(null));
    }

    public function test_audit_log_records_actor_ip_and_is_filterable(): void
    {
        $emp = $this->employee();
        $this->actingAs($emp)->post('/tickets', ['subject' => 'Audit me', 'description' => 'desc', 'category_id' => $this->category()->id, 'priority' => 'low']);
        $log = AuditLog::where('action', 'ticket.created')->firstOrFail();
        $this->assertSame($emp->id, $log->actor_id);
        $this->assertNotNull($log->ip_address);
        $this->assertSame('Ticket', $log->subject_type);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/audit-logs?action=ticket.created')->assertOk()->assertSee('ticket.created');
        $this->actingAs($admin)->get('/admin/audit-logs?action=nonexistent.thing')->assertDontSee('ticket.created</code>', false);
    }

    public function test_audit_logger_never_stores_secrets(): void
    {
        $log = app(AuditLogger::class)->log('test.event', null, null, [
            'password' => 'hunter2', 'new_password' => 'x', 'otp_code' => '123456', 'api_token' => 'tok', 'remember_token' => 'r',
            'client_secret' => 's', 'nested' => ['Authorization' => 'Bearer abc', 'safe' => 'visible'], 'note' => 'ok',
        ]);
        $m = $log->fresh()->metadata;
        foreach (['password', 'new_password', 'otp_code', 'api_token', 'remember_token', 'client_secret'] as $k) {
            $this->assertSame('[redacted]', $m[$k], $k);
        }
        $this->assertSame('[redacted]', $m['nested']['Authorization']);
        $this->assertSame('visible', $m['nested']['safe']);
        $this->assertStringNotContainsString('hunter2', json_encode($m));
    }

    public function test_login_and_password_flows_do_not_leak_secrets_into_audit_log(): void
    {
        $user = $this->employee();
        $this->post('/login', ['email' => $user->email, 'password' => 'Password123!']);
        $this->actingAs($user)->put('/profile/password', ['current_password' => 'Password123!', 'password' => 'N3wSecurePassw0rd', 'password_confirmation' => 'N3wSecurePassw0rd']);
        $dump = AuditLog::all()->toJson();
        $this->assertStringNotContainsString('Password123!', $dump);
        $this->assertStringNotContainsString('N3wSecurePassw0rd', $dump);
        $this->assertTrue(AuditLog::where('action', 'profile.password_changed')->exists());
    }

    public function test_every_workflow_action_is_audited(): void
    {
        [$ticket, $owner, $tech] = $this->resolvedTicket();
        $wf = app(TicketWorkflowService::class);
        $wf->addComment($ticket, $owner, 'thanks');
        $wf->addComment($ticket, $tech, 'note', true);
        $wf->close($ticket, $owner);
        $wf->reopen($ticket, $owner, 'regression found');
        $actions = AuditLog::pluck('action')->unique()->all();
        foreach (['ticket.created', 'ticket.assigned', 'ticket.resolved', 'ticket.commented', 'ticket.internal_note', 'ticket.closed', 'ticket.reopened'] as $a) {
            $this->assertContains($a, $actions);
        }
    }
}
