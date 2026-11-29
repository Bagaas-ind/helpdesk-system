<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'org_name' => ['required', 'string', 'max:80'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'allow_registration' => ['sometimes', 'boolean'],
            'allowed_email_domain' => ['nullable', 'string', 'max:120', 'regex:/^@?[a-z0-9.-]+\.[a-z]{2,}$/i'],
            'default_locale' => ['required', 'in:id,en'],
        ];
    }

    public function attributes(): array
    {
        return __('validation.attributes');
    }
}
