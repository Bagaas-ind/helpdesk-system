<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\UserRole;
use App\Http\Requests\Admin\InviteTechnicianRequest;
use App\Models\TechnicianInvitation;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class InvitationController extends Controller
{
    public function index(): View
    {
        return view('admin.invitations.index', ['invitations' => TechnicianInvitation::where('tenant_id', request()->user()->tenant_id)->with('inviter:id,name')->latest('id')->paginate(15)]);
    }

    public function store(InviteTechnicianRequest $request, InvitationService $service): RedirectResponse
    {
        try {
            $service->invite($request->user(), $request->validated('email'), $request->validated('name'), UserRole::from($request->validated('role')));
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('warning', __('messages.invitations.mail_failed'));
        }

        return back()->with('success', __('messages.invitations.sent'));
    }

    public function resend(Request $request, TechnicianInvitation $invitation, InvitationService $service): RedirectResponse
    {
        abort_unless($invitation->tenant_id === $request->user()->tenant_id, 404);
        $service->resend($request->user(), $invitation);

        return back()->with('success', __('messages.invitations.sent'));
    }

    public function destroy(Request $request, TechnicianInvitation $invitation, InvitationService $service): RedirectResponse
    {
        abort_unless($invitation->tenant_id === $request->user()->tenant_id, 404);
        $service->revoke($request->user(), $invitation);

        return back()->with('success', __('messages.invitations.revoked'));
    }
}
