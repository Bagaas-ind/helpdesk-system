<?php

namespace Tests\Unit;

use App\Enums\TicketStatus;
use App\Models\TechnicianInvitation;
use App\Models\TicketAttachment;
use App\Services\AttachmentService;
use PHPUnit\Framework\TestCase;

class EnumAndModelTest extends TestCase
{
    public function test_active_statuses(): void
    {
        $this->assertSame([TicketStatus::OPEN, TicketStatus::IN_PROGRESS, TicketStatus::REOPENED], TicketStatus::active());
    }

    public function test_status_badge_classes(): void
    {
        $this->assertSame('badge-status-in-progress', TicketStatus::IN_PROGRESS->badge());
    }

    public function test_invitation_token_hash_is_sha256(): void
    {
        $this->assertSame(hash('sha256', 'abc'), TechnicianInvitation::hashToken('abc'));
    }

    public function test_attachment_human_size(): void
    {
        $a = new TicketAttachment;
        $a->size = 2048;
        $this->assertSame('2 KB', $a->humanSize());
        $a->size = 5 * 1024 * 1024;
        $this->assertSame('5.0 MB', $a->humanSize());
    }

    public function test_filename_sanitising(): void
    {
        $svc = (new \ReflectionClass(AttachmentService::class))->newInstanceWithoutConstructor();
        $this->assertSame('passwd.txt', $svc->safeName('../../etc/passwd.txt'));
        $this->assertSame('passwd.txt', $svc->safeName('..\\..\\windows\\passwd.txt'));
        $this->assertSame('file', $svc->safeName('...'));
        $this->assertSame('ab.txt', $svc->safeName("a\x00b<>.txt"));
    }
}
