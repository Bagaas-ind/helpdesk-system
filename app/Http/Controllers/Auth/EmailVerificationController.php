<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('dashboard') : view('auth.verify-email');
    }

    public function verify(Request $request, OtpService $otp): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:'.config('helpdesk.otp.length')]]);
        $otp->verify($request->user(), (string) $request->input('code'));

        return redirect()->route('dashboard')->with('success', __('messages.otp.verified'));
    }

    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }
        try {
            $otp->send($request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e; // cooldown message
        } catch (Throwable $e) {
            report($e);

            return back()->with('warning', __('messages.otp.send_failed'));
        }

        return back()->with('success', __('messages.otp.sent', ['email' => $request->user()->email]));
    }
}
