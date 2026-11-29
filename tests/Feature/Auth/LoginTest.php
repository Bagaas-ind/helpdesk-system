<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_in_both_languages(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->post('/locale', ['locale' => 'en']);
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_user_can_login_and_session_id_is_regenerated(): void
    {
        $user = $this->employee();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123!'])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId(), 'session must be regenerated on login (fixation protection)');
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('actor_id', $user->id)->exists());
    }

    public function test_wrong_password_does_not_authenticate_and_gives_generic_error(): void
    {
        $user = $this->employee();
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'ghost@example.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $user = $this->employee();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        // 6th attempt – even with the CORRECT password – is blocked.
        $this->post('/login', ['email' => $user->email, 'password' => 'Password123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
    }

    public function test_deactivated_account_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'Password123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_with_live_session_is_kicked_out(): void
    {
        $user = $this->employee();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $user->forceFill(['is_active' => false])->save();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout_invalidates_session(): void
    {
        $user = $this->employee();
        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_logout_requires_post_and_forms_carry_csrf_tokens(): void
    {
        $this->assertStringContainsString('name="_token"', $this->get('/login')->getContent());
        $user = $this->employee();
        $this->actingAs($user)->get('/logout')->assertNotFound(); // no GET route exists
        $this->assertAuthenticatedAs($user, 'web'); // a link/img GET can never log somebody out
        // The framework's CSRF middleware (disabled inside the test client by design) is part of the web group.
        $web = implode(',', app('router')->getMiddlewareGroups()['web']);
        $this->assertMatchesRegularExpression('/(VerifyCsrfToken|PreventRequestForgery)/', $web);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/tickets', '/tickets/create', '/profile', '/admin/users'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $r = $this->get('/login');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString("default-src 'self'", $r->headers->get('Content-Security-Policy'));
    }
}
