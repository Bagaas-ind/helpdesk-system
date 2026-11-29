<?php

namespace App\Http\Requests\Ticket;

use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePriorityRequest extends FormRequest
{
    use AuthorizesTicketAction;

    public function authorize(): bool
    {
        return $this->allowedOnRouteTicket('updatePriority');
    }

    public function rules(): array
    {
        return ['priority' => ['required', Rule::in(TicketPriority::values())]];
    }
}
