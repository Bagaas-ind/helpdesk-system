<?php

namespace Tests\Feature\Auth;

use App\Models\OtpVerification;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: string} */
    private function userWithOtp(): array
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $code = null;
        app(OtpService::class)->send($user);
        Notification::assertSentTo($user, EmailOtpNotification::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return [$user, $code];
    }

    public function test_correct_code_verifies_email_and_is_single_use(): void
    {
        [$user, $code] = $this->userWithOtp();

        $this->actingAs($user)->post('/email/verify', ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);

        // consumed -> cannot be replayed
        $user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($user)->post('/email/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_otp_is_stored_hashed_not_plaintext(): void
    {
        [$user, $code] = $this->userWithOtp();
        $row = OtpVerification::where('user_id', $user->id)->firstOrFail();
        $this->assertStringNotContainsString($code, $row->token_hash);
        $this->assertSame(10, (int) config('helpdesk.otp.ttl_minutes'));
    }

    public function test_wrong_code_is_rejected_and_attempts_counted(): void
    {
        [$user] = $this->userWithOtp();
        $this->actingAs($user)->post('/email/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertSame(1, OtpVerification::where('user_id', $user->id)->first()->attempts);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_code_is_locked_after_too_many_attempts_even_if_later_correct(): void
    {
        [$user, $code] = $this->userWithOtp();
        $wrong = $code === '111111' ? '222222' : '111111';
        for ($i = 0; $i < config('helpdesk.otp.max_attempts'); $i++) {
            $this->actingAs($user)->post('/email/verify', ['code' => $wrong]);
        }
        $this->actingAs($user)->post('/email/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at, 'brute force lock-out must hold even for the right code');
    }

    public function test_expired_code_is_rejected(): void
    {
        [$user, $code] = $this->userWithOtp();
        $this->travel(11)->minutes();
        $this->actingAs($user)->post('/email/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_has_cooldown_and_invalidates_previous_code(): void
    {
        [$user, $old] = $this->userWithOtp();
        $this->actingAs($user)->post('/email/verify/resend')->assertSessionHasErrors('code'); // cooldown

        $this->travel(61)->seconds();
        $new = null;
        $this->actingAs($user)->post('/email/verify/resend');
        Notification::assertSentToTimes($user, EmailOtpNotification::class, 2);
        Notification::assertSentTo($user, EmailOtpNotification::class, function ($n) use (&$new) {
            $new = $n->code;

            return true;
        });

        if ($old !== $new) {
            $this->actingAs($user)->post('/email/verify', ['code' => $old])->assertSessionHasErrors('code');
        }
        $this->actingAs($user)->post('/email/verify', ['code' => $new])->assertRedirect(route('dashboard'));
    }

    public function test_code_must_be_six_digits(): void
    {
        [$user] = $this->userWithOtp();
        $this->actingAs($user)->post('/email/verify', ['code' => 'abc'])->assertSessionHasErrors('code');
        $this->actingAs($user)->post('/email/verify', [])->assertSessionHasErrors('code');
    }
}
