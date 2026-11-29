<?php

namespace Tests\Feature\Tickets;

use App\Models\TicketAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function create(array $files, $owner = null)
    {
        $owner ??= $this->employee();

        return [$owner, $this->actingAs($owner)->post('/tickets', [
            'subject' => 'With files', 'description' => 'See attached', 'category_id' => $this->category()->id, 'priority' => 'low', 'attachments' => $files,
        ])];
    }

    public function test_valid_files_are_stored_privately_with_random_names(): void
    {
        [$owner, $res] = $this->create([UploadedFile::fake()->image('screen shot.png', 50, 50), UploadedFile::fake()->createWithContent('error.log', "line1\nline2\n"), UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF")]);
        $res->assertSessionHasNoErrors();

        $this->assertSame(3, TicketAttachment::count());
        foreach (TicketAttachment::all() as $a) {
            Storage::disk('local')->assertExists($a->path);
            $this->assertMatchesRegularExpression('#^tickets/\d+/[A-Za-z0-9]{40}\.(png|log|pdf)$#', $a->path, 'random server-chosen name');
            $this->assertStringNotContainsString('shot', $a->path);
            $this->assertSame('local', $a->disk);
        }
        $this->assertSame('screen shot.png', TicketAttachment::where('mime_type', 'image/png')->first()->original_name);
        $this->assertFileDoesNotExist(public_path('tickets'));
    }

    public function test_executable_and_script_uploads_are_rejected(): void
    {
        foreach (['evil.php', 'evil.phtml', 'run.exe', 'shell.sh', 'page.html', 'x.svg', 'x.js', 'archive.zip', '.htaccess', 'evil.php.png'] as $name) {
            [, $res] = $this->create([UploadedFile::fake()->createWithContent($name, '<?php system($_GET["c"]); ?>')]);
            $res->assertSessionHasErrors('attachments.0');
        }
        $this->assertSame(0, TicketAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_content_must_match_extension_no_php_disguised_as_image(): void
    {
        [, $res] = $this->create([UploadedFile::fake()->createWithContent('photo.png', '<?php echo "pwned"; ?>')]);
        $res->assertSessionHasErrors('attachments.0');
        [, $res] = $this->create([UploadedFile::fake()->createWithContent('report.pdf', 'not really a pdf, just text')]);
        $res->assertSessionHasErrors('attachments.0');
        $this->assertSame(0, TicketAttachment::count());
    }

    public function test_size_and_count_limits(): void
    {
        [, $res] = $this->create([UploadedFile::fake()->create('big.txt', 2048, 'text/plain')]); // limit is 1024 KB in phpunit.xml
        $res->assertSessionHasErrors('attachments.0');
        $files = array_map(fn ($i) => UploadedFile::fake()->createWithContent("f{$i}.txt", 'x'), range(1, 6));
        [, $res] = $this->create($files);
        $res->assertSessionHasErrors('attachments');
    }

    public function test_owner_can_download_but_with_attachment_disposition_and_nosniff(): void
    {
        [$owner] = $this->create([UploadedFile::fake()->createWithContent('notes.txt', 'hello world')]);
        $a = TicketAttachment::firstOrFail();

        $res = $this->actingAs($owner)->get(route('tickets.attachments.download', [$a->ticket_id, $a->id]));
        $res->assertOk();
        $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString('notes.txt', $res->headers->get('Content-Disposition'));
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('application/octet-stream', $res->headers->get('Content-Type'));
    }

    public function test_other_employee_cannot_download_attachment_idor(): void
    {
        [$owner] = $this->create([UploadedFile::fake()->createWithContent('notes.txt', 'private')]);
        $a = TicketAttachment::firstOrFail();
        $this->actingAs($this->employee())->get(route('tickets.attachments.download', [$a->ticket_id, $a->id]))->assertForbidden();
        $this->actingAs($this->technician())->get(route('tickets.attachments.download', [$a->ticket_id, $a->id]))->assertForbidden();
        auth()->logout();
        $this->get(route('tickets.attachments.download', [$a->ticket_id, $a->id]))->assertRedirect(route('login'));
    }

    public function test_attachment_id_from_another_ticket_cannot_be_reached_through_my_ticket(): void
    {
        [$ownerA] = $this->create([UploadedFile::fake()->createWithContent('a.txt', 'A')]);
        $attachmentA = TicketAttachment::firstOrFail();
        $ownB = $this->employee();
        $ticketB = $this->makeTicket($ownB);
        // B tries /tickets/{B's ticket}/attachments/{A's attachment}
        $this->actingAs($ownB)->get("/tickets/{$ticketB->id}/attachments/{$attachmentA->id}")->assertNotFound();
    }

    public function test_assigned_technician_and_admin_can_download(): void
    {
        [$owner] = $this->create([UploadedFile::fake()->createWithContent('n.txt', 'x')]);
        $a = TicketAttachment::firstOrFail();
        $tech = $this->technician();
        app(\App\Services\TicketWorkflowService::class)->assign($a->ticket, $tech, $this->admin());
        $this->actingAs($tech)->get(route('tickets.attachments.download', [$a->ticket_id, $a->id]))->assertOk();
        $this->actingAs($this->admin())->get(route('tickets.attachments.download', [$a->ticket_id, $a->id]))->assertOk();
    }

    public function test_internal_evidence_from_technician_is_hidden_from_employee(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $this->actingAs($tech)->post("/tickets/{$ticket->id}/comments", ['body' => 'evidence attached', 'is_internal' => '1', 'attachments' => [UploadedFile::fake()->createWithContent('dump.log', 'secret dump')]])->assertSessionHasNoErrors();
        $a = TicketAttachment::firstOrFail();
        $this->assertTrue($a->is_internal);

        $this->actingAs($owner)->get(route('tickets.attachments.download', [$ticket->id, $a->id]))->assertForbidden();
        $this->actingAs($owner)->get("/tickets/{$ticket->id}")->assertDontSee('dump.log');
        $this->actingAs($tech)->get(route('tickets.attachments.download', [$ticket->id, $a->id]))->assertOk();
    }

    public function test_employee_cannot_mark_their_upload_internal(): void
    {
        $ticket = $this->makeTicket($owner = $this->employee());
        $this->actingAs($owner)->post("/tickets/{$ticket->id}/comments", ['body' => 'with file', 'is_internal' => '0', 'attachments' => [UploadedFile::fake()->createWithContent('a.txt', 'x')]]);
        $this->assertFalse(TicketAttachment::firstOrFail()->is_internal);
    }

    public function test_path_traversal_in_stored_path_is_refused_and_filename_is_sanitised(): void
    {
        [$owner] = $this->create([UploadedFile::fake()->createWithContent('../../../etc/passwd.txt', 'x')]);
        $a = TicketAttachment::firstOrFail();
        $this->assertStringNotContainsString('..', $a->path);
        $this->assertSame('passwd.txt', $a->original_name);

        $a->forceFill(['path' => 'tickets/'.$a->ticket_id.'/../../.env'])->save();
        $this->actingAs($owner)->get(route('tickets.attachments.download', [$a->ticket_id, $a->id]))->assertNotFound();
    }

    public function test_storage_is_private_not_under_public_path(): void
    {
        $this->assertSame('local', config('helpdesk.uploads.disk'));
        $cfg = require config_path('filesystems.php'); // Storage::fake() rewrites the runtime config, so read the real file
        $this->assertFalse($cfg['disks']['local']['serve']);
        $this->assertStringContainsString('app/private', $cfg['disks']['local']['root']);
        $this->assertStringNotContainsString('public', $cfg['disks']['local']['root']);
    }
}
