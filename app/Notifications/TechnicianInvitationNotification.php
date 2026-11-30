<?php

namespace App\Notifications;

use App\Enums\UserRole;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TechnicianInvitationNotification extends Notification
{
    public function __construct(private string $token, private string $inviter, private CarbonInterface $expiresAt, private UserRole $role)
    {
        $this->locale(app()->getLocale());
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('messages.mail.invite_subject', ['app' => config('app.name')]))
            ->line(__('messages.mail.invite_intro', ['inviter' => $this->inviter, 'app' => config('app.name')]))
            ->line(__('messages.mail.invite_role', ['role' => $this->role->label()]))
            ->action(__('messages.mail.invite_action'), route('invitations.show', $this->token))
            ->line(__('messages.mail.invite_expiry', ['date' => $this->expiresAt->format('d M Y H:i')]))
            ->line(__('messages.mail.invite_ignore'));
    }
}
