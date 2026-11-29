<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'helpdesk:create-admin {email} {--name=Administrator} {--password= : Omit to be prompted securely}';

    protected $description = 'Create (or promote) an administrator account. Admins can never be created through public registration.';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $password = $this->option('password') ?: $this->secret('Password (min 10 chars, mixed case + number)');

        $v = Validator::make(['email' => $email, 'password' => $password], ['email' => ['required', 'email'], 'password' => ['required', PasswordRules::default()]]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->exists ? $user->name : $this->option('name');
        $user->password = $password;
        $user->forceFill(['role' => UserRole::ADMIN, 'is_active' => true, 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        $this->info("Administrator ready: {$email}");

        return self::SUCCESS;
    }
}
