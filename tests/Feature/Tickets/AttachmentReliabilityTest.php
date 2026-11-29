<?php

namespace Tests\Feature\Tickets;

use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Services\AttachmentService;
use App\Services\TicketWorkflowService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Phase 1 hardening: attachment writes are checked, rows are all-or-nothing, and no orphan
 * files / dangling metadata remain after any failure.
 */
class AttachmentReliabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        TicketAttachment::flushEventListeners();
        Mockery::close();
        parent::tearDown();
    }

    private function svc(): AttachmentService
    {
        return app(AttachmentService::class);
    }

    private function txt(string $name = 'a.txt', string $content = 'hello'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /** Replaces the private disk with a mock so we can simulate write failures. */
    private function mockDisk(): \Mockery\MockInterface
    {
        $fs = Mockery::mock(Filesystem::class);
        Storage::shouldReceive('disk')->andReturn($fs);

        return $fs;
    }

    /* ----------------------------------------------------------- success paths */

    public function test_batch_upload_success_creates_rows_files_and_audit_entries(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());

        $saved = $this->svc()->storeMany($ticket, $owner, [$this->txt('a.txt'), $this->txt('b.log', "x\ny\n")]);

        $this->assertCount(2, $saved);
        $this->assertSame(2, TicketAttachment::count());
        foreach ($saved as $a) {
            Storage::disk('local')->assertExists($a->path);
            $this->assertSame('local', $a->disk);
            $this->assertMatchesRegularExpression('#^tickets/'.$ticket->id.'/[A-Za-z0-9]{40}\.(txt|log)$#', $a->path);
        }
        $this->assertSame(2, AuditLog::where('action', 'attachment.uploaded')->count());
    }

    public function test_empty_file_list_is_a_noop(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $this->assertSame([], $this->svc()->storeMany($ticket, $owner, []));
        $this->assertSame(0, TicketAttachment::count());
    }

    /* ----------------------------------------------------------- storage failures */

    public function test_failed_write_stores_no_metadata_and_reports_a_validation_error(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $fs = $this->mockDisk();
        $fs->shouldReceive('putFileAs')->once()->andReturn(false);
        $fs->shouldReceive('delete')->never(); // nothing was written, so nothing to clean

        try {
            $this->svc()->store($ticket, $owner, $this->txt());
            $this->fail('Expected a ValidationException when the disk refuses the write.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attachments', $e->errors());
        }

        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame(0, AuditLog::where('action', 'attachment.uploaded')->count());
    }

    public function test_storage_exception_is_treated_as_failed_write(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $fs = $this->mockDisk();
        $fs->shouldReceive('putFileAs')->once()->andThrow(new RuntimeException('disk full'));

        $this->expectException(ValidationException::class);
        try {
            $this->svc()->store($ticket, $owner, $this->txt());
        } finally {
            $this->assertSame(0, TicketAttachment::count());
        }
    }

    public function test_second_file_write_failure_removes_the_first_file_and_saves_nothing(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $fs = $this->mockDisk();
        $fs->shouldReceive('putFileAs')->twice()->andReturn('tickets/'.$ticket->id.'/first.txt', false);
        $fs->shouldReceive('delete')->once()->with(Mockery::on(fn ($p) => str_starts_with($p, 'tickets/'.$ticket->id.'/')))->andReturn(true);

        try {
            $this->svc()->storeMany($ticket, $owner, [$this->txt('one.txt'), $this->txt('two.txt')]);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attachments', $e->errors());
        }

        $this->assertSame(0, TicketAttachment::count());
    }

    /* ----------------------------------------------------------- database failures */

    public function test_database_failure_after_files_were_written_deletes_the_files_and_rolls_back_rows(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $calls = 0;
        TicketAttachment::creating(function () use (&$calls) {
            if (++$calls === 2) { // first row inserts fine, second blows up -> first must be rolled back too
                throw new RuntimeException('db down');
            }
        });

        try {
            $this->svc()->storeMany($ticket, $owner, [$this->txt('a.txt'), $this->txt('b.txt')]);
            $this->fail('Expected the database failure to propagate.');
        } catch (RuntimeException $e) {
            $this->assertSame('db down', $e->getMessage());
        }

        $this->assertSame(0, TicketAttachment::count(), 'no partial metadata');
        $this->assertSame([], Storage::disk('local')->allFiles(), 'no orphan files');
        $this->assertSame(0, AuditLog::where('action', 'attachment.uploaded')->count());
    }

    /* ----------------------------------------------------------- consistent multi-file handling */

    public function test_one_invalid_file_in_a_batch_writes_nothing_at_all(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());

        try {
            $this->svc()->storeMany($ticket, $owner, [$this->txt('good.txt'), $this->txt('evil.php', '<?php echo 1;')]);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attachments.1', $e->errors());
        }

        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_validation_standards_are_unchanged_in_the_service(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $bad = [
            'php disguised as png' => $this->txt('photo.png', '<?php echo "x"; ?>'),
            'text posing as pdf' => $this->txt('r.pdf', 'just text'),
            'script extension' => $this->txt('run.sh', 'echo hi'),
            'double extension' => $this->txt('evil.php.png', '<?php ?>'),
            'too large' => UploadedFile::fake()->create('big.txt', 2048, 'text/plain'), // limit 1024 KB in phpunit.xml
        ];
        foreach ($bad as $label => $file) {
            try {
                $this->svc()->store($ticket, $owner, $file);
                $this->fail("Should have been rejected: {$label}");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('attachments.0', $e->errors(), $label);
            }
        }
        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_more_files_than_the_configured_maximum_are_rejected_before_writing(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $files = array_map(fn ($i) => $this->txt("f{$i}.txt"), range(1, config('helpdesk.uploads.max_files') + 1));

        $this->expectException(ValidationException::class);
        try {
            $this->svc()->storeMany($ticket, $owner, $files);
        } finally {
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_client_filename_never_reaches_the_storage_path(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $a = $this->svc()->store($ticket, $owner, $this->txt('../../../etc/passwd.txt'));

        $this->assertStringNotContainsString('..', $a->path);
        $this->assertStringNotContainsString('passwd', $a->path);
        $this->assertSame('passwd.txt', $a->original_name);
    }

    /* ----------------------------------------------------------- service-level authorization */

    public function test_users_who_may_not_upload_to_the_ticket_are_refused_by_the_service(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $others = [$this->employee(), $this->technician()];
        $owner->forceFill(['is_active' => false])->save(); // even the owner is refused once deactivated
        $others[] = $owner;

        foreach ($others as $user) {
            try {
                $this->svc()->store($ticket, $user, $this->txt());
                $this->fail('Upload by '.$user->role->value.' should be denied.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_closed_ticket_accepts_no_uploads_through_the_service(): void
    {
        [$ticket, $owner] = $this->resolvedTicket();
        app(TicketWorkflowService::class)->close($ticket, $owner);

        $this->expectException(HttpException::class);
        $this->svc()->store($ticket->fresh(), $owner, $this->txt());
    }

    /* ----------------------------------------------------------- comment + attachments are atomic */

    public function test_comment_with_invalid_attachment_via_service_leaves_no_comment(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());

        try {
            app(TicketWorkflowService::class)->addComment($ticket, $owner, 'see file', false, [$this->txt('evil.php', '<?php ?>')]);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attachments.0', $e->errors());
        }

        $this->assertSame(0, TicketComment::count());
        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame(0, AuditLog::where('action', 'ticket.commented')->count());
    }

    public function test_comment_is_rolled_back_and_files_removed_when_attachment_row_fails(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        TicketAttachment::creating(fn () => throw new RuntimeException('db down'));

        try {
            app(TicketWorkflowService::class)->addComment($ticket, $owner, 'with file', false, [$this->txt()]);
            $this->fail('Expected failure.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(0, TicketComment::count());
        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, AuditLog::where('action', 'ticket.commented')->count());
    }

    public function test_comment_with_attachment_success_via_http_links_attachment_to_comment(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());

        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => 'logs attached', 'attachments' => [$this->txt('e.log', "a\nb\n")]])->assertSessionHasNoErrors();

        $comment = TicketComment::firstOrFail();
        $a = TicketAttachment::firstOrFail();
        $this->assertSame($comment->id, $a->comment_id);
        $this->assertSame($ticket->id, $a->ticket_id);
        Storage::disk('local')->assertExists($a->path);
    }

    public function test_comment_with_invalid_attachment_via_http_saves_no_comment(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());

        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => 'bad file', 'attachments' => [$this->txt('evil.php', '<?php ?>')]])->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, TicketComment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /* ----------------------------------------------------------- ticket + attachments are atomic */

    public function test_ticket_creation_is_rolled_back_when_an_attachment_cannot_be_saved(): void
    {
        $owner = $this->employee();
        $cat = $this->category();
        TicketAttachment::creating(fn () => throw new RuntimeException('db down'));

        try {
            app(TicketWorkflowService::class)->create($owner, [
                'subject' => 'With file', 'description' => 'desc', 'category_id' => $cat->id, 'priority' => 'low',
            ], [$this->txt()]);
            $this->fail('Expected failure.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(0, Ticket::count(), 'no ticket without its attachment (prevents duplicate tickets on retry)');
        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, AuditLog::where('action', 'ticket.created')->count());
    }

    public function test_ticket_creation_with_failed_disk_write_creates_no_ticket(): void
    {
        $owner = $this->employee();
        $cat = $this->category();
        $fs = $this->mockDisk();
        $fs->shouldReceive('putFileAs')->once()->andReturn(false);

        try {
            app(TicketWorkflowService::class)->create($owner, [
                'subject' => 'With file', 'description' => 'desc', 'category_id' => $cat->id, 'priority' => 'low',
            ], [$this->txt()]);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attachments', $e->errors());
        }

        $this->assertSame(0, Ticket::count());
        $this->assertSame(0, TicketAttachment::count());
    }

    public function test_ticket_creation_with_attachments_succeeds_via_http(): void
    {
        $owner = $this->employee();

        $this->actingAs($owner)->post('/tickets', [
            'subject' => 'With files', 'description' => 'See attached', 'category_id' => $this->category()->id, 'priority' => 'low',
            'attachments' => [$this->txt('a.txt'), $this->txt('b.txt')],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Ticket::count());
        $this->assertSame(2, TicketAttachment::count());
        $this->assertSame(Ticket::first()->id, TicketAttachment::first()->ticket_id);
    }
}
