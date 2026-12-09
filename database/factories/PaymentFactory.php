<?php

namespace Database\Factories;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            // The bill always belongs to the subscription's customer.
            'customer_id' => fn (array $attributes) => Subscription::find($attributes['subscription_id'])->customer_id,
            'amount' => 200000,
            'payment_method' => 'cash',
            'status' => 'pending',
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'reference' => null,
            'paid_at' => null,
        ];
    }

    /**
     * A bill that was already paid, with its invoice reference.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'reference' => 'INV-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'paid_at' => now()->subDay(),
        ]);
    }
}
