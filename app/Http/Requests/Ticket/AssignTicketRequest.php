<?php

namespace App\Http\Requests\Ticket;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignTicketRequest extends FormRequest
{
    use AuthorizesTicketAction;

    public function authorize(): bool
    {
        return $this->allowedOnRouteTicket('assign');
    }

    public function rules(): array
    {
        return [
            'technician_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::TECHNICIAN->value)->where('is_active', true)],
        ];
    }

    public function attributes(): array
    {
        return __('validation.attributes');
    }
}
