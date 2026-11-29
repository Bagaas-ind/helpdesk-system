<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class ReopenTicketRequest extends FormRequest
{
    use AuthorizesTicketAction;

    /** TicketPolicy::reopen (owner or admin, RESOLVED/CLOSED) — checked before the input is validated. */
    public function authorize(): bool
    {
        return $this->allowedOnRouteTicket('reopen');
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:2000']];
    }

    public function attributes(): array
    {
        return __('validation.attributes');
    }
}
