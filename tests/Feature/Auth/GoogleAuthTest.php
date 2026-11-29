<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogle(string $id, string $email, bool $verified = true, string $name = 'Gina Google'): void
    {
        $su = new SocialUser;
        $su->id = $id;
        $su->name = $name;
        $su->email = $email;
        $su->user = ['email_verified' => $verified];
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($su);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_new_verified_google_user_becomes_employee(): void
    {
        $this->mockGoogle('g-1', 'gina@example.test');
        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));
        $user = User::where('email', 'gina@example.test')->firstOrFail();
        $this->assertSame(UserRole::EMPLOYEE, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('g-1', $user->google_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_unverified_google_email_is_refused(): void
    {
        $this->mockGoogle('g-2', 'x@example.test', false);
        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
    }

    public function test_google_never_elevates_existing_role(): void
    {
        $tech = $this->technician(['email' => 'tech@example.test']);
        $this->mockGoogle('g-3', 'tech@example.test');
        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));
        $this->assertSame(UserRole::TECHNICIAN, $tech->fresh()->role);
        $this->assertSame('g-3', $tech->fresh()->google_id);
    }

    public function test_pre_registered_unverified_account_has_password_invalidated_when_linked(): void
    {
        // Attacker pre-registers the victim's address with a password they know.
        $squat = User::factory()->unverified()->create(['email' => 'victim@example.test']);
        $this->mockGoogle('g-4', 'victim@example.test');
        $this->get('/auth/google/callback');
        $this->assertFalse(Hash::check('Password123!', $squat->fresh()->password), 'squatter password must stop working');
        $this->assertNotNull($squat->fresh()->email_verified_at);
    }

    public function test_deactivated_user_cannot_use_google(): void
    {
        User::factory()->inactive()->create(['email' => 'off@example.test']);
        $this->mockGoogle('g-5', 'off@example.test');
        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_google_routes_404_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/auth/google')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
    }
}
