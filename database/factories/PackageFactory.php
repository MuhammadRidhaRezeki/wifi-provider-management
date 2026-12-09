<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Package>
 */
class PackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $speed = fake()->randomElement([10, 20, 30, 50, 100]);

        return [
            'name' => 'Home '.$speed.' Mbps',
            'speed_mbps' => $speed,
            'price_monthly' => $speed * 10000,
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    /**
     * A package that is no longer sold: it can still be viewed, but no
     * new subscription may pick it.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
