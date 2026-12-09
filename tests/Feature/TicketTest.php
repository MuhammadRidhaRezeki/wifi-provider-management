<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validData(Customer $customer, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customer->id,
            'subscription_id' => null,
            'technician_id' => null,
            'title' => 'Internet mati total',
            'description' => 'Modem tidak ada sinyal sama sekali.',
            'category' => 'no_connection',
            'priority' => 'high',
        ], $overrides);
    }

    public function test_admin_can_report_a_ticket_and_it_starts_open(): void
    {
        $customer = Customer::factory()->create();
        $subscription = Subscription::factory()->create(['customer_id' => $customer->id]);

        $response = $this->actingAs($this->admin())->post(
            '/tickets',
            $this->validData($customer, ['subscription_id' => $subscription->id])
        );

        $ticket = Ticket::where('customer_id', $customer->id)->firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->resolved_at);
    }

    public function test_ticket_cannot_link_a_subscription_belonging_to_another_customer(): void
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();
        $otherSubscription = Subscription::factory()->create(['customer_id' => $otherCustomer->id]);

        $response = $this->actingAs($this->admin())->post(
            '/tickets',
            $this->validData($customer, ['subscription_id' => $otherSubscription->id])
        );

        $response->assertSessionHasErrors('subscription_id');
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_ticket_creation_rejects_an_invalid_category_or_priority(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin())
            ->post('/tickets', $this->validData($customer, ['category' => 'magic']))
            ->assertSessionHasErrors('category');

        $this->actingAs($this->admin())
            ->post('/tickets', $this->validData($customer, ['priority' => 'critical']))
            ->assertSessionHasErrors('priority');
    }

    public function test_full_ticket_lifecycle_assign_start_resolve_close_reopen(): void
    {
        $admin = $this->admin();
        $technician = User::factory()->technician()->create(['name' => 'Budi Santoso']);
        $ticket = Ticket::factory()->create(['status' => 'open']);

        // Assign (admin only; status stays open).
        $this->actingAs($admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $technician->id])
            ->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame($technician->id, $ticket->fresh()->technician_id);
        $this->assertSame('open', $ticket->fresh()->status);

        // Start (assigned technician).
        $this->actingAs($technician)
            ->post(route('tickets.start', $ticket))
            ->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('in_progress', $ticket->fresh()->status);

        // Resolve (stamps the resolution time).
        $this->actingAs($technician)
            ->post(route('tickets.resolve', $ticket))
            ->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('resolved', $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->resolved_at);

        // Close (admin only).
        $this->actingAs($admin)
            ->post(route('tickets.close', $ticket))
            ->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('closed', $ticket->fresh()->status);

        // Reopen (clears the resolution time, keeps the technician).
        $this->actingAs($admin)
            ->post(route('tickets.reopen', $ticket))
            ->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->resolved_at);
        $this->assertSame($technician->id, $ticket->fresh()->technician_id);
    }

    public function test_wrong_workflow_transitions_are_refused(): void
    {
        $admin = $this->admin();
        $resolved = Ticket::factory()->create(['status' => 'resolved', 'resolved_at' => now()]);
        $closed = Ticket::factory()->create(['status' => 'closed']);

        // A resolved ticket cannot be started.
        $this->actingAs($admin)->post(route('tickets.start', $resolved))
            ->assertSessionHas('error');
        $this->assertSame('resolved', $resolved->fresh()->status);

        // A closed ticket cannot be resolved or closed again.
        $this->actingAs($admin)->post(route('tickets.resolve', $closed))
            ->assertSessionHas('error');
        $this->actingAs($admin)->post(route('tickets.close', $closed))
            ->assertSessionHas('error');
        $this->assertSame('closed', $closed->fresh()->status);

        // An open ticket cannot be closed or reopened.
        $open = Ticket::factory()->create(['status' => 'open']);
        $this->actingAs($admin)->post(route('tickets.close', $open))
            ->assertSessionHas('error');
        $this->actingAs($admin)->post(route('tickets.reopen', $open))
            ->assertSessionHas('error');
        $this->assertSame('open', $open->fresh()->status);
    }

    public function test_technician_cannot_act_on_a_ticket_assigned_to_someone_else(): void
    {
        $assigned = User::factory()->technician()->create();
        $other = User::factory()->technician()->create();
        $ticket = Ticket::factory()->create([
            'status' => 'open',
            'technician_id' => $assigned->id,
        ]);

        $this->actingAs($other)->post(route('tickets.start', $ticket))->assertForbidden();
        $this->actingAs($other)->post(route('tickets.resolve', $ticket))->assertForbidden();
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_ticket_visibility_is_scoped_by_role(): void
    {
        $ownerUser = User::factory()->customer()->create();
        $owner = Customer::factory()->create(['user_id' => $ownerUser->id]);
        $otherUser = User::factory()->customer()->create();
        $other = Customer::factory()->create(['user_id' => $otherUser->id]);
        $ticket = Ticket::factory()->create(['customer_id' => $owner->id]);
        $technician = User::factory()->technician()->create();
        $assignedTicket = Ticket::factory()->create([
            'customer_id' => $other->id,
            'technician_id' => $technician->id,
        ]);

        // Admin sees any ticket; the owner sees their own.
        $this->actingAs($this->admin())->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($ownerUser)->get(route('tickets.show', $ticket))->assertOk();

        // Another customer cannot see it.
        $this->actingAs($otherUser)->get(route('tickets.show', $ticket))->assertForbidden();

        // A technician sees only tickets assigned to them.
        $this->actingAs($technician)->get(route('tickets.show', $ticket))->assertForbidden();
        $this->actingAs($technician)->get(route('tickets.show', $assignedTicket))->assertOk();
    }

    public function test_customer_cannot_open_the_ticket_create_page(): void
    {
        $this->actingAs(User::factory()->customer()->create())
            ->get('/tickets/create')
            ->assertForbidden();
    }
}
