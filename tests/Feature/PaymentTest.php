<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function subscriptionWithPackage(int $price = 200000): Subscription
    {
        $package = Package::factory()->create(['price_monthly' => $price]);

        return Subscription::factory()->create([
            'package_id' => $package->id,
            'start_date' => '2026-12-01',
            'end_date' => '2027-01-01',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_generate_the_next_bill_at_the_package_price(): void
    {
        $subscription = $this->subscriptionWithPackage(200000);

        $response = $this->actingAs($this->admin())
            ->post(route('subscriptions.payments.generate', $subscription));

        $payment = Payment::where('subscription_id', $subscription->id)->firstOrFail();
        $response->assertRedirect(route('payments.show', $payment));
        $this->assertSame('pending', $payment->status);
        $this->assertSame(200000, $payment->amount);
        $this->assertSame('2026-12-01', $payment->period_start->format('Y-m-d'));
        $this->assertSame('2026-12-31', $payment->period_end->format('Y-m-d'));
        $this->assertSame('Rp 200.000', $payment->formatted_amount);
    }

    public function test_generate_is_refused_while_an_earlier_bill_is_unpaid(): void
    {
        $subscription = $this->subscriptionWithPackage();
        Payment::factory()->create(['subscription_id' => $subscription->id, 'status' => 'pending']);

        $response = $this->actingAs($this->admin())
            ->post(route('subscriptions.payments.generate', $subscription));

        $response->assertRedirect(route('subscriptions.show', $subscription));
        $response->assertSessionHas('error');
        $this->assertSame(1, Payment::where('subscription_id', $subscription->id)->count());
    }

    public function test_generate_continues_after_the_latest_billed_period(): void
    {
        $subscription = $this->subscriptionWithPackage(150000);
        Payment::factory()->paid()->create([
            'subscription_id' => $subscription->id,
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ]);

        $this->actingAs($this->admin())
            ->post(route('subscriptions.payments.generate', $subscription));

        $payment = Payment::where('subscription_id', $subscription->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $this->assertSame('2027-01-01', $payment->period_start->format('Y-m-d'));
        $this->assertSame('2027-01-31', $payment->period_end->format('Y-m-d'));
        $this->assertSame(150000, $payment->amount);
    }

    public function test_mark_paid_stamps_time_and_invoice_reference(): void
    {
        $payment = Payment::factory()->create(['status' => 'pending', 'reference' => null]);

        $response = $this->actingAs($this->admin())
            ->post(route('payments.mark-paid', $payment));

        $response->assertRedirect(route('payments.show', $payment));
        $payment = $payment->fresh();
        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('INV-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT), $payment->reference);
    }

    public function test_marking_an_already_paid_bill_is_refused(): void
    {
        $payment = Payment::factory()->paid()->create();

        $response = $this->actingAs($this->admin())
            ->post(route('payments.mark-paid', $payment));

        $response->assertRedirect(route('payments.show', $payment));
        $response->assertSessionHas('error');
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_manual_bill_cannot_overlap_an_existing_bill(): void
    {
        $subscription = $this->subscriptionWithPackage();
        Payment::factory()->create([
            'subscription_id' => $subscription->id,
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ]);

        $response = $this->actingAs($this->admin())->post('/payments', [
            'subscription_id' => $subscription->id,
            'amount' => 200000,
            'payment_method' => 'cash',
            'period_start' => '2026-12-15',
            'period_end' => '2027-01-14',
        ]);

        $response->assertSessionHasErrors('period_start');
        $this->assertSame(1, Payment::where('subscription_id', $subscription->id)->count());
    }

    public function test_manual_bill_is_created_pending_for_a_free_period(): void
    {
        $subscription = $this->subscriptionWithPackage();

        $response = $this->actingAs($this->admin())->post('/payments', [
            'subscription_id' => $subscription->id,
            'amount' => 200000,
            'payment_method' => 'qris',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ]);

        $payment = Payment::where('subscription_id', $subscription->id)->firstOrFail();
        $response->assertRedirect(route('payments.show', $payment));
        $this->assertSame('pending', $payment->status);
        $this->assertSame('qris', $payment->payment_method);
        $this->assertSame($subscription->customer_id, $payment->customer_id);
    }

    public function test_receipt_visibility_is_scoped_to_the_owning_customer(): void
    {
        $ownerUser = User::factory()->customer()->create();
        $owner = Customer::factory()->create(['user_id' => $ownerUser->id]);
        $otherUser = User::factory()->customer()->create();
        $payment = Payment::factory()->create(['customer_id' => $owner->id]);

        $this->actingAs($this->admin())->get(route('payments.show', $payment))->assertOk();
        $this->actingAs($ownerUser)->get(route('payments.show', $payment))->assertOk();
        $this->actingAs($otherUser)->get(route('payments.show', $payment))->assertForbidden();
    }

    public function test_technician_cannot_list_payments_but_admin_can_open_the_report(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->get('/payments')
            ->assertForbidden();

        $this->actingAs($this->admin())->get('/payments/report')->assertOk();
        $this->actingAs(User::factory()->customer()->create())
            ->get('/payments/report')
            ->assertForbidden();
    }
}
