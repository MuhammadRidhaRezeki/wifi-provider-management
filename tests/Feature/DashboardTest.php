<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_loads_with_business_stats(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin WiFi']);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Welcome, Admin WiFi');
        $response->assertViewHas('stats', fn (array $stats) => array_key_exists('customers', $stats)
            && array_key_exists('subscriptions', $stats)
            && array_key_exists('open_tickets', $stats)
            && array_key_exists('revenue_this_month', $stats));
    }

    public function test_technician_dashboard_loads_with_assigned_ticket_stats(): void
    {
        $technician = User::factory()->technician()->create();

        $response = $this->actingAs($technician)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('stats', fn (array $stats) => array_key_exists('assigned_open_tickets', $stats)
            && array_key_exists('assigned_resolved_tickets', $stats)
            && array_key_exists('installs', $stats));
    }

    public function test_customer_dashboard_loads_without_a_customer_profile(): void
    {
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('my_subscription', fn ($shown) => $shown === null);
    }

    public function test_customer_dashboard_loads_with_their_own_subscription(): void
    {
        $customerUser = User::factory()->customer()->create();
        $customer = Customer::factory()->create(['user_id' => $customerUser->id]);
        $subscription = \App\Models\Subscription::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($customerUser)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('my_subscription', fn ($shown) => $shown->is($subscription));
    }
}
