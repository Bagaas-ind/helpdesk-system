<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(function (Ticket $ticket) {
            if (! $ticket->tenant_id && $ticket->reporter?->tenant_id) {
                $ticket->tenant_id = $ticket->reporter->tenant_id;
                $category = $ticket->category;
                if ($category && $category->tenant_id !== $ticket->tenant_id) {
                    $category->forceFill(['tenant_id' => $ticket->tenant_id])->save();
                }
            }
        });
    }

    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'reference' => 'HD-'.now()->format('Y').'-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'user_id' => User::factory(),
            'category_id' => TicketCategory::factory(),
            'subject' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'priority' => TicketPriority::MEDIUM,
            'status' => TicketStatus::OPEN,
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function assignedTo(User $tech): static
    {
        return $this->state(['assigned_to_id' => $tech->id, 'assigned_at' => now()]);
    }
}
