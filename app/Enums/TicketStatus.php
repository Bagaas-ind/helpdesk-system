<?php

namespace App\Enums;

enum TicketStatus: string
{
    case OPEN = 'open';
    case ASSIGNED = 'assigned';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';
    case REOPENED = 'reopened';

    /** The ONLY legal transitions. Everything else is rejected by TicketWorkflowService. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::OPEN => [self::ASSIGNED],
            self::ASSIGNED => [self::IN_PROGRESS],
            self::IN_PROGRESS => [self::RESOLVED],
            self::RESOLVED => [self::CLOSED, self::REOPENED],
            self::CLOSED => [self::REOPENED],
            self::REOPENED => [self::ASSIGNED, self::IN_PROGRESS],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Statuses in which the ticket is still being worked on. */
    public static function active(): array
    {
        return [self::OPEN, self::ASSIGNED, self::IN_PROGRESS, self::REOPENED];
    }

    public function label(): string
    {
        return __('messages.statuses.'.$this->value);
    }

    public function badge(): string
    {
        return 'badge-status-'.str_replace('_', '-', $this->value);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
