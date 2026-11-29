<?php

namespace App\Enums;

enum TicketPriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return __('messages.priorities.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::LOW => 'badge-priority-low',
            self::MEDIUM => 'badge-priority-medium',
            self::HIGH => 'badge-priority-high',
            self::CRITICAL => 'badge-priority-critical',
        };
    }

    /** Priorities an employee may pick when filing a ticket (critical is admin-only). */
    public static function employeeSelectable(): array
    {
        return [self::LOW, self::MEDIUM, self::HIGH];
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
