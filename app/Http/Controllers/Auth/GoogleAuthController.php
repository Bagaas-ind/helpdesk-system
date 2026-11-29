<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        abort_unless(config('services.google.client_id'), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(AuditLogger $audit): RedirectResponse
    {
        abort_unless(config('services.google.client_id'), 404);

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => __('messages.auth.google_failed')]);
        }

        $email = Str::lower((string) $google->getEmail());
        // Google's raw payload carries `email_verified`; only a verified Google email may sign in / link.
        $verified = filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($email === '' || ! $verified) {
            return redirect()->route('login')->withErrors(['email' => __('messages.auth.google_unverified')]);
        }

        $user = User::where('google_id', $google->getId())->first() ?? User::where('email', $email)->first();

        if (! $user) {
            // OAuth cannot create a tenant-less employee. Company owners must onboard through /trial,
            // while employees and technicians must use a workspace invitation.
            return redirect()->route('trial')->withErrors(['email' => __('messages.auth.google_workspace_required')]);
        } else {
            if (! $user->is_active) {
                return redirect()->route('login')->withErrors(['email' => __('messages.auth.deactivated')]);
            }
            if ($user->google_id && $user->google_id !== $google->getId()) {
                return redirect()->route('login')->withErrors(['email' => __('messages.auth.google_failed')]);
            }
            if (! $user->google_id) {
                // Account takeover guard: an UNVERIFIED local account could have been pre-registered by an
                // attacker who knows its password. Invalidate that password before linking.
                if (! $user->hasVerifiedEmail()) {
                    $user->forceFill(['password' => Str::random(64), 'remember_token' => Str::random(60)]);
                }
                $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
                $audit->log('auth.google_linked', $user, $user);
            }
        }

        if (! $user->tenant_id) {
            return redirect()->route('login')->withErrors(['email' => __('messages.auth.google_workspace_required')]);
        }

        Auth::login($user);
        request()->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $audit->log('auth.login_google', $user, $user);

        return redirect()->intended(route('dashboard'));
    }
}
