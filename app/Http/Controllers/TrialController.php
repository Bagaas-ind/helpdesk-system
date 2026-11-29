<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OtpService;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TrialController extends Controller
{
    public function store(
        Request $request,
        OtpService $otp,
        AuditLogger $audit
    ): RedirectResponse {
        
$validated = $request->validate([
    'full_name' => ['required', 'string', 'max:201'],
    'email' => ['required', 'email', 'max:255', 'unique:users,email'],
    'company_name' => ['required', 'string', 'max:255'],
    'company_size' => [
        'required',
        Rule::in(['1-10', '11-50', '51-200', '201-500', '501+']),
    ],
    'password' => ['required', 'confirmed', PasswordRules::default()],
]);

// Pecah nama lengkap di server, bukan mengandalkan JavaScript.
$nameParts = preg_split(
    '/\s+/',
    trim($validated['full_name']),
    -1,
    PREG_SPLIT_NO_EMPTY
) ?: [];

$validated['first_name'] = array_shift($nameParts) ?? '';
$validated['last_name'] = implode(' ', $nameParts);


        try {
            $user = DB::transaction(function () use ($validated): User {
                $base = Str::slug($validated['company_name']) ?: 'workspace';
                $subdomain = $base;
                $suffix = 2;

                while (Tenant::query()->where('subdomain', $subdomain)->exists()) {
                    $subdomain = $base.'-'.$suffix++;
                }

                $tenant = Tenant::create([
                    'name' => $validated['company_name'],
                    'company_size' => $validated['company_size'],
                    'subdomain' => $subdomain,
                    'plan' => 'trial',
                    'trial_ends_at' => now()->addDays(14),
                ]);

                $user = new User([
                    'name' => trim($validated['first_name'].' '.$validated['last_name']),
                    'email' => Str::lower($validated['email']),
                    'password' => $validated['password'],
                    'locale' => app()->getLocale(),
                ]);

                $user->forceFill([
                    'tenant_id' => $tenant->id,
                    'role' => UserRole::ADMIN,
                    'is_active' => true,
                ])->save();

                return $user;
            });

            Auth::login($user);
            $request->session()->regenerate();

            $audit->log(
                'tenant.trial_started',
                $user,
                $user,
                ['tenant_id' => $user->tenant_id]
            );

            try {
                $otp->send($user);
            } catch (Throwable $mailError) {
                report($mailError);

                return redirect()
                    ->route('verification.notice')
                    ->with('warning', __('messages.otp.send_failed'));
            }

            return redirect()
                ->route('verification.notice')
                ->with('success', __('messages.otp.sent', [
                    'email' => $user->email,
                ]));

        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'trial' => 'Workspace belum dapat dibuat. Silakan periksa data dan coba kembali.',
            ])->withInput(
                $request->except(['password', 'password_confirmation'])
            );
        }
    }
}
