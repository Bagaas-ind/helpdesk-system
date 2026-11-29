<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Production-safe seeder: default categories, default settings and ONE administrator.
 * The admin password comes from HELPDESK_ADMIN_PASSWORD; if unset a random one is generated and shown ONCE.
 * Demo data lives in DemoSeeder and is never run automatically in production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Hardware', 'hardware'], ['Software', 'software'], ['Network', 'network'], ['Printer', 'printer'], ['Account Access', 'account-access'], ['Other', 'other']] as [$name, $slug]) {
            TicketCategory::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }

        foreach (Setting::DEFAULTS as $key => $value) {
            if (! Setting::query()->whereKey($key)->exists()) {
                Setting::put($key, $value);
            }
        }

        $email = strtolower(config('helpdesk.seed_admin.email'));
        if (! User::where('email', $email)->exists()) {
            $password = config('helpdesk.seed_admin.password') ?: Str::password(16);
            $generated = ! config('helpdesk.seed_admin.password');

            $admin = new User(['name' => config('helpdesk.seed_admin.name'), 'email' => $email, 'password' => $password, 'locale' => 'id']);
            $admin->forceFill(['role' => UserRole::ADMIN, 'is_active' => true, 'email_verified_at' => now()])->save();

            $this->command?->info("Administrator created: {$email}");
            if ($generated) {
                $this->command?->warn("Generated password (shown once, change it after login): {$password}");
            }
        }

        if (app()->environment('local') && config('app.debug')) {
            $this->call(DemoSeeder::class);
        }
    }
}
