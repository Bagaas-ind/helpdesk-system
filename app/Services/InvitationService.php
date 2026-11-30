<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\TechnicianInvitation;
use App\Models\User;
use App\Notifications\TechnicianInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public function __construct(private AuditLogger $audit) {}

    public function invite(User $admin, string $email, ?string $name, UserRole $role = UserRole::TECHNICIAN): TechnicianInvitation
    {
        $email = Str::lower(trim($email));
        if (! $admin->tenant_id || ! in_array($role, [UserRole::TECHNICIAN, UserRole::EMPLOYEE], true)) { abort(403); }
        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('messages.invitations.email_exists')]);
        }

        return DB::transaction(function () use ($admin, $email, $name, $role) {
            // Revoke any older pending invitation for the same address.
            TechnicianInvitation::where('tenant_id', $admin->tenant_id)->where('email', $email)->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);

            return $this->create($admin, $email, $name, $role);
        });
    }

    public function resend(User $admin, TechnicianInvitation $invitation): TechnicianInvitation
    {
        if (! $admin->tenant_id || $invitation->tenant_id !== $admin->tenant_id) { abort(404); }
        if ($invitation->accepted_at !== null) {
            throw ValidationException::withMessages(['invitation' => __('messages.invitations.already_accepted')]);
        }

        return DB::transaction(function () use ($admin, $invitation) {
            $invitation->forceFill(['revoked_at' => now()])->save();

            return $this->create($admin, $invitation->email, $invitation->name, UserRole::tryFrom($invitation->role) ?? UserRole::TECHNICIAN);
        });
    }

    public function revoke(User $admin, TechnicianInvitation $invitation): void
    {
        if ($invitation->tenant_id !== $admin->tenant_id) { abort(404); }
        if ($invitation->accepted_at !== null) {
            throw ValidationException::withMessages(['invitation' => __('messages.invitations.already_accepted')]);
        }
        $invitation->forceFill(['revoked_at' => now()])->save();
        $this->audit->log('invitation.revoked', $admin, $invitation, ['email' => $invitation->email]);
    }

    /** Accept an invitation: creates a verified, active invited team-member account. The token is single-use. */
    public function accept(string $plainToken, string $name, string $password): User
    {
        return DB::transaction(function () use ($plainToken, $name, $password) {
            $invitation = TechnicianInvitation::where('token_hash', TechnicianInvitation::hashToken($plainToken))->lockForUpdate()->first();
            if (! $invitation || ! $invitation->tenant_id || ! $invitation->isUsable()) {
                abort(410, __('messages.invitations.invalid'));
            }
            if (User::where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['email' => __('messages.invitations.email_exists')]);
            }

            $user = new User(['name' => $name, 'email' => $invitation->email, 'password' => $password, 'locale' => app()->getLocale()]);
            $role = UserRole::tryFrom($invitation->role) ?? UserRole::TECHNICIAN;
            if (! in_array($role, [UserRole::TECHNICIAN, UserRole::EMPLOYEE], true)) { abort(410, __('messages.invitations.invalid')); }
            $user->forceFill(['tenant_id' => $invitation->tenant_id, 'role' => $role, 'is_active' => true, 'email_verified_at' => now()])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();
            $this->audit->log('invitation.accepted', $user, $invitation, ['email' => $invitation->email]);

            return $user;
        });
    }

    public function findUsable(string $plainToken): ?TechnicianInvitation
    {
        $invitation = TechnicianInvitation::where('token_hash', TechnicianInvitation::hashToken($plainToken))->first();

        return $invitation && $invitation->isUsable() ? $invitation : null;
    }

    private function create(User $admin, string $email, ?string $name, UserRole $role): TechnicianInvitation
    {
        $token = Str::random(64);
        $invitation = new TechnicianInvitation([
            'email' => $email,
            'role' => $role->value,
            'name' => $name,
            'token_hash' => TechnicianInvitation::hashToken($token),
            'invited_by_id' => $admin->id,
            'tenant_id' => $admin->tenant_id,
            'expires_at' => now()->addHours((int) config('helpdesk.invitation_ttl_hours')),
        ]);
        $invitation->save();

        Notification::route('mail', $email)->notify(new TechnicianInvitationNotification($token, $admin->name, $invitation->expires_at, $role));
        $this->audit->log('invitation.sent', $admin, $invitation, ['email' => $email]);

        return $invitation;
    }
}
