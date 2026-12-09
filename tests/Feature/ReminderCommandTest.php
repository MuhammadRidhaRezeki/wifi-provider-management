<?php

namespace Tests\Feature;

use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReminderCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_subscriptions_are_flipped_to_expired(): void
    {
        $overdue = Subscription::factory()->overdue()->create();

        $this->artisan('subscriptions:remind-expiring')
            ->expectsOutput('Marked 1 overdue subscription(s) as expired.')
            ->assertExitCode(0);

        $this->assertSame('expired', $overdue->fresh()->status);
    }

    public function test_subscriptions_ending_soon_are_listed_with_customer_and_package(): void
    {
        $subscription = Subscription::factory()->expiringSoon(5)->create();

        $this->artisan('subscriptions:remind-expiring')
            ->expectsOutput('1 subscription(s) expiring within 14 days:')
            ->expectsTable(
                ['Customer', 'Package', 'Ends', 'Days left'],
                [[
                    $subscription->customer->name,
                    $subscription->package->name,
                    $subscription->end_date->format('d M Y'),
                    (string) now()->startOfDay()->diffInDays($subscription->end_date, false),
                ]]
            )
            ->assertExitCode(0);
    }

    public function test_nothing_expiring_reports_so(): void
    {
        $this->artisan('subscriptions:remind-expiring')
            ->expectsOutput('No subscriptions expiring within 14 days.')
            ->assertExitCode(0);
    }

    public function test_days_option_narrows_the_reminder_window(): void
    {
        Subscription::factory()->expiringSoon(20)->create();

        $this->artisan('subscriptions:remind-expiring', ['--days' => 14])
            ->expectsOutput('No subscriptions expiring within 14 days.')
            ->assertExitCode(0);

        $this->artisan('subscriptions:remind-expiring', ['--days' => 30])
            ->expectsOutput('1 subscription(s) expiring within 30 days:')
            ->assertExitCode(0);
    }
}
