<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class ResolveTicketRequest extends FormRequest
{
    use AuthorizesTicketAction;

    /** TicketPolicy::resolve (assigned technician, IN_PROGRESS) — checked before the input is validated. */
    public function authorize(): bool
    {
        return $this->allowedOnRouteTicket('resolve');
    }

    public function rules(): array
    {
        return ['resolution_notes' => ['required', 'string', 'min:10', 'max:5000']];
    }

    public function attributes(): array
    {
        return __('validation.attributes');
    }
}
