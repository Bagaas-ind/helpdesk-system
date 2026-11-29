<?php

namespace App\Services;

use App\Models\OtpVerification;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Email OTP verification. The code is random, stored only as a hash, expires, is single-use,
 * has a bounded number of attempts, and (re)sending is rate limited by a cooldown.
 */
class OtpService
{
    public function __construct(private AuditLogger $audit) {}

    /** Issue a fresh OTP (invalidating older ones) and email it. */
    public function send(User $user): void
    {
        $cooldown = (int) config('helpdesk.otp.resend_cooldown_seconds');
        $last = OtpVerification::where('user_id', $user->id)->latest('id')->first();
        if ($last && $last->last_sent_at->gt(now()->subSeconds($cooldown))) {
            $wait = $last->last_sent_at->copy()->addSeconds($cooldown)->diffInSeconds(now(), true);
            throw ValidationException::withMessages(['code' => __('messages.otp.wait', ['seconds' => (int) ceil($wait)])]);
        }

        $length = (int) config('helpdesk.otp.length');
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($user, $code) {
            OtpVerification::where('user_id', $user->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);
            OtpVerification::create([
                'user_id' => $user->id,
                'token_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes((int) config('helpdesk.otp.ttl_minutes')),
                'last_sent_at' => now(),
            ]);
        });

        $user->notify(new EmailOtpNotification($code, (int) config('helpdesk.otp.ttl_minutes')));
        $this->audit->log('auth.otp_sent', $user, $user);
    }

    /** Verify a submitted code. Returns true and marks the email verified on success. */
    public function verify(User $user, string $code): bool
    {
        // The state change (attempt counter / lock-out) MUST be committed even when verification fails,
        // so the outcome is computed inside the transaction and the exception is thrown only after commit.
        $result = DB::transaction(function () use ($user, $code) {
            $otp = OtpVerification::where('user_id', $user->id)->whereNull('consumed_at')->latest('id')->lockForUpdate()->first();

            if (! $otp || $otp->expires_at->isPast()) {
                return 'expired';
            }
            if ($otp->attempts >= (int) config('helpdesk.otp.max_attempts')) {
                $otp->forceFill(['consumed_at' => now()])->save();

                return 'too_many';
            }
            if (! Hash::check($code, $otp->token_hash)) {
                $otp->increment('attempts');
                $this->audit->log('auth.otp_failed', $user, $user);

                return 'invalid';
            }

            $otp->forceFill(['consumed_at' => now()])->save();
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->audit->log('auth.email_verified', $user, $user);

            return 'ok';
        });

        if ($result !== 'ok') {
            throw ValidationException::withMessages(['code' => __('messages.otp.'.$result)]);
        }

        return true;
    }
}
