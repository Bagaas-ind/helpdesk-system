<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    public static function default(): Password
    {
        return Password::min(10)->letters()->mixedCase()->numbers();
    }
}
