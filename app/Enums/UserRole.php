<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case TECHNICIAN = 'technician';
    case EMPLOYEE = 'employee';

    public function label(): string
    {
        return __('messages.roles.'.$this->value);
    }
}
