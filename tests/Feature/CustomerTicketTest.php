<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Slice 9 — customer self-service tickets: a customer reports their
 * own problem and can reopen their own ticket, but can never file
 * for somebody else, self-assign a technician, or self-declare an
 * urgent priority.
 */
class CustomerTicketTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A customer login linked to an active customer profile.
     *
     * @return array{0: User, 1: Customer}
     */
    private function customerLogin(array $customerOverrides = []): array
    {
        $user = User::factory()->customer()->create();
        $customer = Customer::factory()->create(array_merge(
            ['user_id' => $user->id],
            $customerOverrides
        ));

        return [$user, $customer];
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'subscription_id' => null,
            'title' => 'Internet mati sejak pagi',
            'description' => 'Modem lampu LOS merah, sudah restart dua kali.',
            'category' => 'no_connection',
            'priority' => 'high',
        ], $overrides);
    }

    public function test_customer_can_open_the_report_form_and_sees_only_own_active_subscriptions(): void
    {
        [$user, $customer] = $this->customerLogin();
        $own = Subscription::factory()->create(['customer_id' => $customer->id]);
        $expired = Subscription::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'expired',
        ]);
        $other = Subscription::factory()->create();

        $this->actingAs($user)
            ->get('/my-tickets/create')
            ->assertOk()
            ->assertSee('Report a problem')
            ->assertSee('#'.$own->id.' —')
            ->assertDontSee('#'.$expired->id.' —')
            ->assertDontSee('#'.$other->id.' —');
    }

    public function test_customer_reports_a_ticket_that_starts_open_and_unassigned(): void
    {
        [$user, $customer] = $this->customerLogin();
        $subscription = Subscription::factory()->create(['customer_id' => $customer->id]);

        $response = $this->actingAs($user)->post(
            '/my-tickets',
            $this->validData(['subscription_id' => $subscription->id])
        );

        $ticket = Ticket::firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame($customer->id, $ticket->customer_id);
        $this->assertSame($subscription->id, $ticket->subscription_id);
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->technician_id);
        $this->assertNull($ticket->resolved_at);
    }

    public function test_forged_customer_technician_and_status_fields_are_ignored(): void
    {
        [$user, $customer] = $this->customerLogin();
        $victim = Customer::factory()->create();
        $technician = User::factory()->technician()->create();

        $this->actingAs($user)->post('/my-tickets', $this->validData([
            'customer_id' => $victim->id,
            'technician_id' => $technician->id,
            'status' => 'closed',
        ]))->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertSame($customer->id, $ticket->customer_id);
        $this->assertNull($ticket->technician_id);
        $this->assertSame('open', $ticket->status);
    }

    public function test_customer_cannot_link_another_customers_or_an_inactive_subscription(): void
    {
        [$user, $customer] = $this->customerLogin();
        $otherSubscription = Subscription::factory()->create();
        $ownExpired = Subscription::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'expired',
        ]);

        $this->actingAs($user)
            ->post('/my-tickets', $this->validData(['subscription_id' => $otherSubscription->id]))
            ->assertSessionHasErrors('subscription_id');

        $this->actingAs($user)
            ->post('/my-tickets', $this->validData(['subscription_id' => $ownExpired->id]))
            ->assertSessionHasErrors('subscription_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_customer_cannot_self_declare_urgent_priority(): void
    {
        [$user] = $this->customerLogin();

        $this->actingAs($user)
            ->post('/my-tickets', $this->validData(['priority' => 'urgent']))
            ->assertSessionHasErrors('priority');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_customer_is_capped_at_three_open_tickets_but_resolved_ones_do_not_count(): void
    {
        [$user, $customer] = $this->customerLogin();
        Ticket::factory()->count(2)->create(['customer_id' => $customer->id, 'status' => 'open']);
        Ticket::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        // Two open + one resolved: still allowed (third open ticket).
        $this->actingAs($user)
            ->post('/my-tickets', $this->validData())
            ->assertRedirect();
        $this->assertDatabaseCount('tickets', 4);

        // Now three are open: the next report is refused.
        $this->actingAs($user)
            ->post('/my-tickets', $this->validData(['title' => 'Satu lagi']))
            ->assertSessionHasErrors('title');
        $this->assertDatabaseCount('tickets', 4);
    }

    public function test_unlinked_or_inactive_customer_cannot_self_report(): void
    {
        $unlinked = User::factory()->customer()->create();

        $this->actingAs($unlinked)
            ->get('/my-tickets/create')
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHas('error');

        $this->actingAs($unlinked)
            ->post('/my-tickets', $this->validData())
            ->assertRedirect(route('tickets.index'));

        [$suspendedUser] = $this->customerLogin(['status' => 'suspended']);

        $this->actingAs($suspendedUser)
            ->post('/my-tickets', $this->validData())
            ->assertRedirect(route('tickets.index'));

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_admin_and_technician_cannot_use_the_customer_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $technician = User::factory()->technician()->create();

        $this->actingAs($admin)->get('/my-tickets/create')->assertForbidden();
        $this->actingAs($technician)->post('/my-tickets', $this->validData())->assertForbidden();
    }

    public function test_customer_can_reopen_own_resolved_ticket_and_the_technician_stays(): void
    {
        [$user, $customer] = $this->customerLogin();
        $technician = User::factory()->technician()->create();
        $ticket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'technician_id' => $technician->id,
            'status' => 'resolved',
            'resolved_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->post("/my-tickets/{$ticket->id}/reopen")
            ->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertSame($technician->id, $ticket->technician_id);
    }

    public function test_customer_cannot_reopen_another_customers_or_an_already_open_ticket(): void
    {
        [$user, $customer] = $this->customerLogin();
        $otherTicket = Ticket::factory()->create([
            'status' => 'closed',
            'resolved_at' => now()->subDay(),
        ]);
        $openTicket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'open',
        ]);

        $this->actingAs($user)
            ->post("/my-tickets/{$otherTicket->id}/reopen")
            ->assertForbidden();
        $this->assertSame('closed', $otherTicket->fresh()->status);

        $this->actingAs($user)
            ->post("/my-tickets/{$openTicket->id}/reopen")
            ->assertRedirect(route('tickets.show', $openTicket))
            ->assertSessionHas('error');
        $this->assertSame('open', $openTicket->fresh()->status);
    }
}
