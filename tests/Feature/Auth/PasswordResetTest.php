<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_to_registered_email(): void
    {
        Notification::fake();
        $user = $this->employee();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_response_is_identical_for_unknown_email_so_accounts_cannot_be_enumerated(): void
    {
        Notification::fake();
        $known = $this->post('/forgot-password', ['email' => $this->employee()->email]);
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.test']);
        $this->assertSame(session('success'), __('messages.auth.reset_link_sent'));
        $known->assertSessionHasNoErrors();
        $unknown->assertSessionHasNoErrors();
        Notification::assertNothingSentTo(User::factory()->make());
    }

    public function test_password_can_be_reset_with_valid_token_and_old_password_stops_working(): void
    {
        $user = $this->employee();
        $token = Password::createToken($user);

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'BrandNewPass99', 'password_confirmation' => 'BrandNewPass99'])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('BrandNewPass99', $user->fresh()->password));
        $this->assertFalse(Hash::check('Password123!', $user->fresh()->password));
        $this->post('/login', ['email' => $user->email, 'password' => 'BrandNewPass99'])->assertRedirect(route('dashboard'));
    }

    public function test_token_cannot_be_reused(): void
    {
        $user = $this->employee();
        $token = Password::createToken($user);
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'BrandNewPass99', 'password_confirmation' => 'BrandNewPass99'];
        $this->post('/reset-password', $data)->assertRedirect(route('login'));
        $this->post('/reset-password', array_merge($data, ['password' => 'AnotherPass123', 'password_confirmation' => 'AnotherPass123']))->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('BrandNewPass99', $user->fresh()->password));
    }

    public function test_invalid_token_and_weak_password_are_rejected(): void
    {
        $user = $this->employee();
        $this->post('/reset-password', ['token' => 'bogus', 'email' => $user->email, 'password' => 'BrandNewPass99', 'password_confirmation' => 'BrandNewPass99'])->assertSessionHasErrors('email');
        $token = Password::createToken($user);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'weak', 'password_confirmation' => 'weak'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Password123!', $user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->employee();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'BrandNewPass99', 'password_confirmation' => 'BrandNewPass99'])->assertSessionHasErrors('email');
    }
}
