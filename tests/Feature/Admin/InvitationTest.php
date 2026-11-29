<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\TechnicianInvitation;
use App\Models\User;
use App\Notifications\TechnicianInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function invite(string $email = 'newtech@example.test'): string
    {
        Notification::fake();
        $token = null;
        $this->actingAs($this->admin())->post('/admin/invitations', ['email' => $email, 'name' => 'New Tech'])->assertSessionHasNoErrors();
        Notification::assertSentOnDemand(TechnicianInvitationNotification::class, function ($n, $channels, $notifiable) use (&$token, $email) {
            $r = new \ReflectionProperty($n, 'token');
            $token = $r->getValue($n);

            return $notifiable->routes['mail'] === $email;
        });
        auth()->logout();

        return $token;
    }

    public function test_admin_invites_technician_and_only_hash_is_stored(): void
    {
        $token = $this->invite();
        $inv = TechnicianInvitation::firstOrFail();
        $this->assertNotSame($token, $inv->token_hash);
        $this->assertSame(hash('sha256', $token), $inv->token_hash);
        $this->assertTrue($inv->isUsable());
    }

    public function test_accepting_creates_verified_active_technician(): void
    {
        $token = $this->invite();
        $this->get("/invitations/{$token}")->assertOk()->assertSee('newtech@example.test');
        $this->post("/invitations/{$token}", ['name' => 'Tom Tech', 'password' => 'Str0ngPassw0rd', 'password_confirmation' => 'Str0ngPassw0rd', 'role' => 'admin', 'email' => 'other@example.test'])->assertRedirect(route('dashboard'));

        $u = User::where('email', 'newtech@example.test')->firstOrFail();
        $this->assertSame(UserRole::TECHNICIAN, $u->role, 'role is fixed by the invitation, not the request');
        $this->assertNotNull($u->email_verified_at);
        $this->assertTrue($u->is_active);
        $this->assertDatabaseMissing('users', ['email' => 'other@example.test']);
        $this->assertAuthenticatedAs($u);
    }

    public function test_token_is_single_use(): void
    {
        $token = $this->invite();
        $data = ['name' => 'Tom', 'password' => 'Str0ngPassw0rd', 'password_confirmation' => 'Str0ngPassw0rd'];
        $this->post("/invitations/{$token}", $data);
        auth()->logout();
        $this->get("/invitations/{$token}")->assertStatus(410);
        $this->post("/invitations/{$token}", $data)->assertStatus(410);
        $this->assertSame(1, User::where('email', 'newtech@example.test')->count());
    }

    public function test_expired_and_revoked_and_bogus_tokens_are_refused(): void
    {
        $token = $this->invite();
        $this->get('/invitations/'.str_repeat('a', 64))->assertStatus(410);
        $this->travel(73)->hours();
        $this->get("/invitations/{$token}")->assertStatus(410);
        $this->travelBack();

        $token2 = $this->invite('second@example.test');
        TechnicianInvitation::where('email', 'second@example.test')->update(['revoked_at' => now()]);
        $this->get("/invitations/{$token2}")->assertStatus(410);
    }

    public function test_cannot_invite_existing_user_and_reinvite_revokes_old_link(): void
    {
        $this->employee(['email' => 'taken@example.test']);
        $this->actingAs($this->admin())->post('/admin/invitations', ['email' => 'taken@example.test'])->assertSessionHasErrors('email');
        auth()->logout();

        $first = $this->invite('dup@example.test');
        $second = $this->invite('dup@example.test');
        $this->get("/invitations/{$first}")->assertStatus(410);
        $this->get("/invitations/{$second}")->assertOk();
    }

    public function test_admin_can_resend_and_revoke(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/invitations', ['email' => 'r@example.test']);
        $inv = TechnicianInvitation::firstOrFail();
        $this->actingAs($admin)->post("/admin/invitations/{$inv->id}/resend")->assertSessionHasNoErrors();
        $this->assertNotNull($inv->fresh()->revoked_at);
        $new = TechnicianInvitation::whereNull('revoked_at')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/invitations/{$new->id}")->assertSessionHasNoErrors();
        $this->assertNotNull($new->fresh()->revoked_at);
        $this->actingAs($admin)->get('/admin/invitations')->assertOk()->assertSee('r@example.test');
    }

    public function test_weak_password_on_accept_is_rejected(): void
    {
        $token = $this->invite();
        $this->post("/invitations/{$token}", ['name' => 'Tom', 'password' => 'weak', 'password_confirmation' => 'weak'])->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'newtech@example.test']);
    }
}
