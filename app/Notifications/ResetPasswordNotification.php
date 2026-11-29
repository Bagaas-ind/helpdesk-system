<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(__('messages.mail.reset_subject', ['app' => config('app.name')]))
            ->greeting(__('messages.mail.hello', ['name' => $notifiable->name]))
            ->line(__('messages.mail.reset_intro'))
            ->action(__('messages.mail.reset_action'), $url)
            ->line(__('messages.mail.reset_expiry', ['minutes' => $minutes]))
            ->line(__('messages.mail.reset_ignore'));
    }
}
