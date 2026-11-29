<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        abort_unless(Setting::bool('allow_registration'), 403, __('messages.auth.registration_closed'));

        return view('auth.register');
    }

    public function store(RegisterRequest $request, OtpService $otp, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();

        // Public registration ALWAYS creates an inactive-until-verified EMPLOYEE. Role is set here, never from input.
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'locale' => app()->getLocale()]);
        $user->forceFill(['role' => UserRole::EMPLOYEE, 'is_active' => true])->save();
        $audit->log('auth.registered', $user, $user);

        Auth::login($user);
        $request->session()->regenerate();

        try {
            $otp->send($user);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('verification.notice')->with('warning', __('messages.otp.send_failed'));
        }

        return redirect()->route('verification.notice')->with('success', __('messages.otp.sent', ['email' => $user->email]));
    }
}
