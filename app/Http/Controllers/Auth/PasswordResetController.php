<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    /** Always answers identically, so the form cannot be used to discover which emails are registered. */
    public function email(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $status = Password::sendResetLink($request->only('email'));
        if ($status === Password::RESET_LINK_SENT) {
            $audit->log('auth.password_reset_requested', null, null, ['email' => $request->input('email')]);
        }

        return back()->with('success', __('messages.auth.reset_link_sent'));
    }

    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRules::default()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($audit) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)]);
                if (! $user->hasVerifiedEmail()) {
                    $user->forceFill(['email_verified_at' => now()]); // proved control of the mailbox
                }
                $user->save();
                event(new PasswordReset($user));
                $audit->log('auth.password_reset', $user, $user);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', __('messages.auth.password_reset_done'));
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => __('messages.auth.reset_invalid')]);
    }
}
