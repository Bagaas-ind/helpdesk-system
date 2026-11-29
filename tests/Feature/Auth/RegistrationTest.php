<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge(['name' => 'Jane Doe', 'email' => 'jane@example.test', 'password' => 'Str0ngPassw0rd', 'password_confirmation' => 'Str0ngPassw0rd'], $over);
    }

    public function test_registration_page_is_reachable(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_registration_creates_unverified_employee_and_sends_otp(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload())->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'jane@example.test')->firstOrFail();
        $this->assertSame(UserRole::EMPLOYEE, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->is_active);
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, EmailOtpNotification::class);
        $this->assertTrue(AuditLog::where('action', 'auth.registered')->exists());
    }

    public function test_public_registration_can_never_create_admin_or_technician(): void
    {
        Notification::fake();
        foreach (['admin', 'technician'] as $i => $role) {
            $this->post('/register', $this->payload([
                'email' => "attacker{$i}@example.test", 'role' => $role, 'is_active' => 1,
                'email_verified_at' => now()->toDateTimeString(),
            ]));
            $user = User::where('email', "attacker{$i}@example.test")->firstOrFail();
            $this->assertSame(UserRole::EMPLOYEE, $user->role, "role={$role} must be ignored");
            $this->assertNull($user->email_verified_at, 'email_verified_at must be ignored');
            auth()->logout();
        }
    }

    public function test_password_is_hashed_and_policy_enforced(): void
    {
        Notification::fake();
        $this->post('/register', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['password' => 'alllowercase1234', 'password_confirmation' => 'alllowercase1234']))->assertSessionHasErrors('password');

        $this->post('/register', $this->payload());
        $stored = User::where('email', 'jane@example.test')->value('password');
        $this->assertNotSame('Str0ngPassw0rd', $stored);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Str0ngPassw0rd', $stored));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->employee(['email' => 'jane@example.test']);
        $this->post('/register', $this->payload())->assertSessionHasErrors('email');
    }

    public function test_unverified_user_cannot_reach_application_pages(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get('/tickets')->assertRedirect(route('verification.notice'));
    }

    public function test_registration_can_be_closed_and_domain_restricted(): void
    {
        Notification::fake();
        $this->seedSettings(['allow_registration' => '0']);
        $this->get('/register')->assertForbidden();
        $this->post('/register', $this->payload())->assertForbidden();

        $this->seedSettings(['allow_registration' => '1', 'allowed_email_domain' => 'corp.test']);
        $this->post('/register', $this->payload())->assertSessionHasErrors('email');
        $this->post('/register', $this->payload(['email' => 'ok@corp.test']))->assertRedirect(route('verification.notice'));
        $this->assertSame('1', Setting::get('allow_registration'));
    }
}
