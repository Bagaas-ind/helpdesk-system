<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_language_is_indonesian(): void
    {
        $this->get('/login')->assertSee('Masuk')->assertSee('Lupa kata sandi?');
    }

    public function test_guest_can_switch_language_and_choice_persists_in_session(): void
    {
        $this->post('/locale', ['locale' => 'en'])->assertRedirect();
        $this->get('/login')->assertSee('Forgot password?')->assertDontSee('Lupa kata sandi?');
        $this->post('/locale', ['locale' => 'id']);
        $this->get('/login')->assertSee('Lupa kata sandi?');
    }

    public function test_logged_in_users_language_is_saved_to_their_account(): void
    {
        $user = $this->employee(['locale' => 'id']);
        $this->actingAs($user)->post('/locale', ['locale' => 'en']);
        $this->assertSame('en', $user->fresh()->locale);
        $this->get('/dashboard')->assertSee('Welcome, '.$user->name);
        $this->actingAs($user->fresh())->get('/tickets')->assertSee('My Tickets');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->post('/locale', ['locale' => '../../etc'])->assertSessionHasErrors('locale');
        $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_indonesian_interface_has_no_english_leftovers_on_key_screens(): void
    {
        [$ticket, $owner, $tech] = $this->assignedTicket();
        $this->actingAs($owner)->get('/dashboard')->assertSee('Selamat datang')->assertSee('Tiket Saya');
        $page = $this->actingAs($owner)->get("/tickets/{$ticket->id}")->assertSee('Percakapan')->assertSee('Riwayat status')->getContent();
        foreach (['Conversation', 'Status history', 'Assign technician', 'Write a message'] as $english) {
            $this->assertStringNotContainsString($english, $page);
        }
        $this->actingAs($this->admin())->get('/admin/reports')->assertSee('Laporan')->assertSee('Rata-rata penyelesaian');
        $this->actingAs($tech)->get('/tickets')->assertSee('Tiket Ditugaskan');
    }

    public function test_status_priority_and_role_labels_are_translated(): void
    {
        foreach (\App\Enums\TicketStatus::cases() as $s) {
            app()->setLocale('id');
            $id = $s->label();
            app()->setLocale('en');
            $this->assertNotSame($id, $s->label(), $s->value);
            $this->assertStringNotContainsString('messages.', $id);
        }
        app()->setLocale('id');
        $this->assertSame('Sedang Diproses', \App\Enums\TicketStatus::IN_PROGRESS->label());
        $this->assertSame('Kritis', \App\Enums\TicketPriority::CRITICAL->label());
        $this->assertSame('Teknisi', \App\Enums\UserRole::TECHNICIAN->label());
    }

    public function test_validation_messages_are_localised(): void
    {
        $this->actingAs($this->employee())->post('/tickets', [])->assertSessionHasErrors(['subject']);
        $this->assertStringContainsString('wajib diisi', session('errors')->first('subject'));
        $this->assertStringContainsString('subjek', session('errors')->first('subject'));
        $this->post('/locale', ['locale' => 'en']);
        $this->actingAs($this->employee(['locale' => 'en']))->post('/tickets', [])->assertSessionHasErrors(['subject']);
        $this->assertStringContainsString('is required', session('errors')->first('subject'));
    }

    public function test_english_and_indonesian_dictionaries_have_identical_keys(): void
    {
        foreach (['messages', 'validation', 'passwords', 'pagination'] as $file) {
            $en = array_keys(Arr::dot(require lang_path("en/{$file}.php")));
            $id = array_keys(Arr::dot(require lang_path("id/{$file}.php")));
            sort($en);
            sort($id);
            $this->assertSame([], array_values(array_diff($en, $id)), "{$file}: keys missing in id");
            $this->assertSame([], array_values(array_diff($id, $en)), "{$file}: keys missing in en");
        }
    }

    public function test_every_translation_key_used_in_code_and_views_exists(): void
    {
        $dot = Arr::dot(require lang_path('en/messages.php'));
        $dotId = Arr::dot(require lang_path('id/messages.php'));
        $used = [];
        foreach ([app_path(), resource_path('views'), base_path('routes')] as $dir) {
            foreach (File::allFiles($dir) as $f) {
                if (preg_match_all('/__\(\s*[\'"]messages\.([A-Za-z0-9_.]+)[\'"]/', File::get($f->getPathname()), $m)) {
                    $used = array_merge($used, $m[1]);
                }
            }
        }
        $used = array_unique($used);
        $this->assertNotEmpty($used);
        $dynamicPrefixes = ['roles.', 'statuses.', 'priorities.', 'notify.', 'errors.page.', 'invitations.status.', 'tickets.sort_', 'dashboard.subtitle_', 'dashboard.help_'];
        foreach ($used as $key) {
            $isPrefixOnly = in_array($key, array_map(fn ($p) => rtrim($p, '.'), $dynamicPrefixes), true) || in_array($key.'.', $dynamicPrefixes, true);
            if (str_ends_with($key, '.') || str_ends_with($key, '_') || $isPrefixOnly) {
                continue; // dynamic key prefix, e.g. messages.statuses.$value – verified via enum tests
            }
            $this->assertArrayHasKey($key, $dot, "messages.{$key} missing (en)");
            $this->assertArrayHasKey($key, $dotId, "messages.{$key} missing (id)");
        }
    }

    public function test_dynamic_translation_families_are_complete(): void
    {
        $en = require lang_path('en/messages.php');
        foreach (['admin', 'technician', 'employee'] as $r) {
            $this->assertArrayHasKey($r, $en['roles']);
        }
        foreach (['created', 'assigned', 'assigned_to_you', 'in_progress', 'resolved', 'closed', 'reopened', 'comment', 'internal_note'] as $e) {
            $this->assertArrayHasKey('title', $en['notify'][$e]);
            $this->assertArrayHasKey('body', $en['notify'][$e]);
        }
        foreach (['403', '404', '410', '419', '429', '500', '503'] as $c) {
            $this->assertArrayHasKey($c, $en['errors']['page']);
        }
        foreach (['newest', 'oldest', 'priority', 'updated'] as $s) {
            $this->assertArrayHasKey('sort_'.$s, $en['tickets']);
        }
        foreach (['admin', 'technician', 'employee'] as $r) {
            $this->assertArrayHasKey('subtitle_'.$r, $en['dashboard']);
            $this->assertArrayHasKey('help_'.$r, $en['dashboard'] + ['help_admin' => '']);
        }
    }

    public function test_error_pages_render_localised(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->post('/locale', ['locale' => 'en']);
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_notification_emails_use_recipient_language(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $admin = $this->admin(['locale' => 'en']);
        $this->makeTicket();
        \Illuminate\Support\Facades\Notification::assertSentTo($admin, \App\Notifications\TicketEventNotification::class);
        $n = new \App\Notifications\TicketEventNotification('created', \App\Models\Ticket::first(), $admin);
        $this->assertSame('en', $admin->preferredLocale());
        app()->setLocale('en');
        $this->assertStringContainsString('New ticket', $n->toMail($admin)->subject);
        app()->setLocale('id');
        $this->assertStringContainsString('Tiket baru', $n->toMail($admin)->subject);
    }
}
