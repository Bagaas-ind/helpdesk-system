<?php

namespace App\Http\Requests\Ticket;

use App\Rules\AllowedUpload;
use Illuminate\Foundation\Http\FormRequest;

class CommentRequest extends FormRequest
{
    use AuthorizesTicketAction;

    /** TicketPolicy::comment, or addInternalNote when is_internal is set (same selection as the controller) — checked before the input is validated. */
    public function authorize(): bool
    {
        return $this->allowedOnRouteTicket($this->boolean('is_internal') ? 'addInternalNote' : 'comment');
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['sometimes', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:'.config('helpdesk.uploads.max_files')],
            'attachments.*' => [new AllowedUpload],
        ];
    }

    public function attributes(): array
    {
        return __('validation.attributes');
    }
}
