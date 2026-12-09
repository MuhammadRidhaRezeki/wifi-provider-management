<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validData(Customer $customer, Package $package, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customer->id,
            'package_id' => $package->id,
            'technician_id' => null,
            'start_date' => '2026-12-01',
            'end_date' => '2027-01-01',
            'status' => 'active',
            'installation_fee' => 100000,
            'installation_date' => '2026-12-01',
            'notes' => null,
        ], $overrides);
    }

    public function test_admin_can_create_a_subscription(): void
    {
        $customer = Customer::factory()->create();
        $package = Package::factory()->create(['price_monthly' => 200000]);

        $response = $this->actingAs($this->admin())
            ->post('/subscriptions', $this->validData($customer, $package));

        $subscription = Subscription::where('customer_id', $customer->id)->firstOrFail();
        $response->assertRedirect(route('subscriptions.show', $subscription));
        $this->assertSame(200000, $subscription->monthly_price);
        $this->assertTrue($subscription->isActive());
    }

    public function test_second_active_subscription_for_the_same_customer_is_refused(): void
    {
        $customer = Customer::factory()->create();
        $package = Package::factory()->create();
        Subscription::factory()->create(['customer_id' => $customer->id, 'status' => 'active']);

        $response = $this->actingAs($this->admin())
            ->post('/subscriptions', $this->validData($customer, $package));

        $response->assertSessionHasErrors('customer_id');
        $this->assertSame(1, Subscription::where('customer_id', $customer->id)->count());
    }

    public function test_subscription_cannot_use_an_inactive_package(): void
    {
        $customer = Customer::factory()->create();
        $package = Package::factory()->inactive()->create();

        $this->actingAs($this->admin())
            ->post('/subscriptions', $this->validData($customer, $package))
            ->assertSessionHasErrors('package_id');
    }

    public function test_subscription_rejects_an_end_date_before_its_start_date(): void
    {
        $customer = Customer::factory()->create();
        $package = Package::factory()->create();

        $this->actingAs($this->admin())
            ->post('/subscriptions', $this->validData($customer, $package, [
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('end_date');
    }

    public function test_renew_extends_the_end_date_by_one_month_from_a_future_end_date(): void
    {
        $subscription = Subscription::factory()->create([
            'start_date' => '2026-12-01',
            'end_date' => '2027-01-01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin())
            ->post(route('subscriptions.renew', $subscription));

        $response->assertRedirect(route('subscriptions.show', $subscription));
        $this->assertSame('2027-02-01', $subscription->fresh()->end_date->format('Y-m-d'));
        $this->assertSame('active', $subscription->fresh()->status);
    }

    public function test_cancelled_subscription_cannot_be_renewed(): void
    {
        $subscription = Subscription::factory()->create(['status' => 'cancelled']);

        $response = $this->actingAs($this->admin())
            ->post(route('subscriptions.renew', $subscription));

        $response->assertSessionHas('error');
        $this->assertSame('cancelled', $subscription->fresh()->status);
    }

    public function test_cancel_marks_a_subscription_cancelled_but_keeps_the_record(): void
    {
        $subscription = Subscription::factory()->create(['status' => 'active']);

        $response = $this->actingAs($this->admin())
            ->post(route('subscriptions.cancel', $subscription));

        $response->assertRedirect(route('subscriptions.show', $subscription));
        $this->assertSame('cancelled', $subscription->fresh()->status);
        $this->assertDatabaseHas('subscriptions', ['id' => $subscription->id]);
    }

    public function test_cancelling_twice_is_refused(): void
    {
        $subscription = Subscription::factory()->create(['status' => 'cancelled']);

        $response = $this->actingAs($this->admin())
            ->post(route('subscriptions.cancel', $subscription));

        $response->assertSessionHas('error');
        $this->assertSame('cancelled', $subscription->fresh()->status);
    }

    public function test_customer_and_technician_cannot_manage_subscriptions(): void
    {
        $this->actingAs(User::factory()->customer()->create())
            ->get('/subscriptions')
            ->assertForbidden();
        $this->actingAs(User::factory()->technician()->create())
            ->get('/subscriptions')
            ->assertForbidden();
    }
}
