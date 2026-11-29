<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'locale']))->save(); // role / email can never change here
        session(['locale' => $user->locale]);
        $audit->log('profile.updated', $user, $user);

        return back()->with('success', __('messages.profile.updated'));
    }

    public function password(UpdatePasswordRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill(['password' => $request->validated('password'), 'remember_token' => Str::random(60)])->save();
        Auth::logoutOtherDevices($request->validated('password'));
        $audit->log('profile.password_changed', $user, $user);

        return back()->with('success', __('messages.profile.password_changed'));
    }
}
