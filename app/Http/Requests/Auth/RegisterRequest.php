<?php

namespace App\Http\Requests\Auth;

use App\Models\Setting;
use App\Support\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Only name/email/password are accepted. Role can never come from the request. */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Setting::bool('allow_registration');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRules::default()],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $domain = strtolower(trim((string) Setting::get('allowed_email_domain')));
            if ($domain !== '' && ! str_ends_with(strtolower((string) $this->input('email')), '@'.ltrim($domain, '@'))) {
                $v->errors()->add('email', __('messages.auth.domain_not_allowed', ['domain' => $domain]));
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function attributes(): array
    {
        return __('validation.attributes');
    }
}
