<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Tenant> */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'company_size' => '1-10',
            'subdomain' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999999),
            'plan' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'default_locale' => 'id',
        ];
    }
}
