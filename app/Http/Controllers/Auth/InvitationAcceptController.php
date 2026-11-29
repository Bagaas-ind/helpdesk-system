<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\InvitationService;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvitationAcceptController extends Controller
{
    public function show(string $token, InvitationService $invitations): View
    {
        $invitation = $invitations->findUsable($token);
        abort_unless($invitation, 410, __('messages.invitations.invalid'));

        return view('invitations.accept', compact('invitation', 'token'));
    }

    public function store(Request $request, string $token, InvitationService $invitations): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', PasswordRules::default()],
        ]);

        $user = $invitations->accept($token, $data['name'], $data['password']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('messages.invitations.welcome'));
    }
}
