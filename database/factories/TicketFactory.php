<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'subscription_id' => null,
            'technician_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'category' => 'other',
            'priority' => 'medium',
            'status' => 'open',
            'resolved_at' => null,
        ];
    }

    /**
     * A ticket linked to the customer's own subscription, as the
     * create form produces it.
     */
    public function forCustomer(Customer $customer, ?Subscription $subscription = null): static
    {
        return $this->state(fn (array $attributes) => [
            'customer_id' => $customer->id,
            'subscription_id' => $subscription?->id,
        ]);
    }
}
