<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent synchronously on purpose: a verification code must be delivered immediately. */
class EmailOtpNotification extends Notification
{
    public function __construct(public readonly string $code, private int $minutes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('messages.mail.otp_subject', ['app' => config('app.name')]))
            ->greeting(__('messages.mail.hello', ['name' => $notifiable->name]))
            ->line(__('messages.mail.otp_intro'))
            ->line('**'.$this->code.'**')
            ->line(__('messages.mail.otp_expiry', ['minutes' => $this->minutes]))
            ->line(__('messages.mail.otp_ignore'));
    }
}
