<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->address(),
            'id_card_number' => null,
            'status' => 'active',
            'notes' => null,
        ];
    }

    /**
     * A walk-in customer with no login account and no email on file.
     */
    public function walkIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
            'email' => null,
        ]);
    }
}
