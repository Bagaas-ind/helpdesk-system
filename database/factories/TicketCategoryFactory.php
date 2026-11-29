<?php

namespace Database\Factories;

use App\Models\TicketCategory;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TicketCategoryFactory extends Factory
{
    protected $model = TicketCategory::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return ['tenant_id' => Tenant::factory(), 'name' => Str::title($name), 'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999), 'is_active' => true];
    }
}
