<?php

namespace App\Http\Requests\Ticket;

use App\Enums\TicketPriority;
use App\Rules\AllowedUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Ticket::class);
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:10000'],
            'category_id' => ['required', 'integer', Rule::exists('ticket_categories', 'id')->where('is_active', true)],
            'priority' => ['required', Rule::in(array_map(fn ($p) => $p->value, TicketPriority::employeeSelectable()))],
            'attachments' => ['nullable', 'array', 'max:'.config('helpdesk.uploads.max_files')],
            'attachments.*' => [new AllowedUpload],
        ];
    }

    public function attributes(): array
    {
        return __('validation.attributes');
    }
}
