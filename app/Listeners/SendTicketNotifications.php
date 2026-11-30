<?php

namespace App\Listeners;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Events\TicketCommentAdded;
use App\Events\TicketCreated;
use App\Events\TicketStatusChanged;
use App\Models\User;
use App\Notifications\TicketEventNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Turns domain events into notifications (database + mail). A mail-transport failure must never
 * break the user's action, so delivery errors are reported and swallowed.
 */
class SendTicketNotifications
{
    public function onCreated(TicketCreated $e): void
    {
        $this->send($this->admins($e->ticket->tenant_id), new TicketEventNotification('created', $e->ticket, $e->ticket->reporter));
    }

    public function onStatusChanged(TicketStatusChanged $e): void
    {
        $t = $e->ticket->loadMissing(['reporter', 'technician']);
        $actor = $e->actor;

        if (($e->context['assigned'] ?? false) === true) {
            $this->send($this->only($t->technician, $actor), new TicketEventNotification('assigned', $t, $actor));
            $this->send($this->only($t->reporter, $actor), new TicketEventNotification('assigned_to_you', $t, $actor));

            return;
        }

        switch ($e->to) {
            case TicketStatus::RESOLVED:
                $this->send($this->only($t->reporter, $actor), new TicketEventNotification('resolved', $t, $actor));
                break;
            case TicketStatus::CLOSED:
                $this->send($this->only($t->technician, $actor), new TicketEventNotification('closed', $t, $actor));
                break;
            case TicketStatus::REOPENED:
                $to = $this->only($t->technician, $actor)->merge($this->admins($t->tenant_id)->reject(fn ($u) => $u->is($actor)))->unique('id');
                $this->send($to, new TicketEventNotification('reopened', $t, $actor, $e->context['reason'] ?? null));
                break;
            case TicketStatus::IN_PROGRESS:
                $this->send($this->only($t->reporter, $actor), new TicketEventNotification('in_progress', $t, $actor));
                break;
            default:
                break;
        }
    }

    public function onComment(TicketCommentAdded $e): void
    {
        $t = $e->ticket->loadMissing(['reporter', 'technician']);
        if ($e->comment->is_internal_note) {
            // Internal notes are never sent to the employee.
            $recipients = collect([$t->technician])->merge($this->admins($t->tenant_id));
        } else {
            $recipients = collect([$t->reporter, $t->technician]);
        }
        $recipients = $recipients->filter(fn ($u) => $u && $u->is_active && ! $u->is($e->author))->unique('id');
        $this->send($recipients, new TicketEventNotification($e->comment->is_internal_note ? 'internal_note' : 'comment', $t, $e->author));
    }

    private function admins(int $tenantId)
    {
        return User::active()->where('tenant_id', $tenantId)->where('role', UserRole::ADMIN->value)->get();
    }

    private function only(?User $user, User $actor)
    {
        return collect([$user])->filter(fn ($u) => $u && $u->is_active && ! $u->is($actor));
    }

    private function send($users, TicketEventNotification $notification): void
    {
        if (count($users) === 0) {
            return;
        }
        try {
            Notification::send($users, $notification);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
