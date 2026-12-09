<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subscription>
 */
class SubscriptionFactory extends Factory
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
            'package_id' => Package::factory(),
            'technician_id' => null,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => 'active',
            'installation_fee' => 100000,
            'installation_date' => now()->subMonth()->toDateString(),
            'notes' => null,
        ];
    }

    /**
     * A subscription whose paid period already ended: the reminder
     * command should flip it to "expired".
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
    }

    /**
     * A subscription ending within the reminder window.
     */
    public function expiringSoon(int $days = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'start_date' => now()->subDays(25)->toDateString(),
            'end_date' => now()->addDays($days)->toDateString(),
        ]);
    }
}
