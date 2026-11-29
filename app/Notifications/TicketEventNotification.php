<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One notification class for all ticket events. With QUEUE_CONNECTION=database/redis the mail part
 * is processed by `php artisan queue:work`; with the default `sync` it is sent immediately.
 * Only ids/short text are stored – never secrets. Internal notes never include their body.
 */
class TicketEventNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $event,
        public Ticket $ticket,
        public ?User $actor = null,
        public ?string $extra = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('['.$this->ticket->reference.'] '.__('messages.notify.'.$this->event.'.title'))
            ->greeting(__('messages.mail.hello', ['name' => $notifiable->name]))
            ->line($this->text())
            ->line(__('messages.tickets.subject').': '.$this->ticket->subject);
        if ($this->extra) {
            $mail->line(__('messages.tickets.reason').': '.$this->extra);
        }

        return $mail->action(__('messages.notify.view_ticket'), route('tickets.show', $this->ticket));
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'ticket_id' => $this->ticket->id,
            'reference' => $this->ticket->reference,
            'subject' => $this->ticket->subject,
            'actor' => $this->actor?->name,
        ];
    }

    private function text(): string
    {
        return __('messages.notify.'.$this->event.'.body', ['reference' => $this->ticket->reference, 'actor' => $this->actor?->name ?? '-']);
    }
}
