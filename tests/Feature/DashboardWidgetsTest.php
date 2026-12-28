<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Slice 8 — admin operations widgets on the dashboard: overdue bills,
 * unassigned tickets, technician workload and package popularity.
 */
class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_bills_are_pending_bills_past_their_period_end(): void
    {
        $admin = User::factory()->admin()->create();

        $overdue = Payment::factory()->create([
            'amount' => 150000,
            'period_start' => today()->subMonths(2)->toDateString(),
            'period_end' => today()->subMonth()->toDateString(),
        ]);
        // Due today: still payable, not overdue yet.
        Payment::factory()->create(['period_end' => today()->toDateString()]);
        // Paid late is history, not an overdue bill.
        Payment::factory()->paid()->create([
            'period_end' => today()->subMonth()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Overdue bills');
        $response->assertViewHas('stats', fn (array $stats) => $stats['overdue_payments'] === 1
            && (int) $stats['overdue_amount'] === 150000);
        $response->assertViewHas('overdue_payments', fn ($shown) => $shown->count() === 1
            && $shown->first()->is($overdue));
        $this->assertTrue($overdue->isOverdue());
    }

    public function test_overdue_bills_are_listed_oldest_period_first(): void
    {
        $admin = User::factory()->admin()->create();

        $newer = Payment::factory()->create(['period_end' => today()->subDays(3)->toDateString()]);
        $older = Payment::factory()->create(['period_end' => today()->subDays(40)->toDateString()]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertViewHas('overdue_payments', fn ($shown) => $shown->first()->is($older)
            && $shown->last()->is($newer));
    }

    public function test_unassigned_tickets_are_open_tickets_without_a_technician(): void
    {
        $admin = User::factory()->admin()->create();
        $technician = User::factory()->technician()->create();

        $unassigned = Ticket::factory()->create(['title' => 'No signal at home', 'priority' => 'urgent']);
        Ticket::factory()->create(['technician_id' => $technician->id]);
        // Resolved and unassigned is finished work, not a queue item.
        Ticket::factory()->create(['status' => 'resolved', 'resolved_at' => now()]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Unassigned tickets');
        $response->assertViewHas('stats', fn (array $stats) => $stats['unassigned_tickets'] === 1);
        $response->assertViewHas('unassigned_tickets', fn ($shown) => $shown->count() === 1
            && $shown->first()->is($unassigned));
    }

    public function test_unassigned_tickets_are_listed_highest_priority_first(): void
    {
        $admin = User::factory()->admin()->create();

        Ticket::factory()->create(['title' => 'Low priority job', 'priority' => 'low']);
        $urgent = Ticket::factory()->create(['title' => 'Urgent outage', 'priority' => 'urgent']);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertViewHas('unassigned_tickets', fn ($shown) => $shown->first()->is($urgent));
    }

    public function test_technician_workload_counts_open_resolved_and_installs(): void
    {
        $admin = User::factory()->admin()->create();
        $busy = User::factory()->technician()->create(['name' => 'Busy Technician']);
        $quiet = User::factory()->technician()->create(['name' => 'Quiet Technician']);

        Ticket::factory()->count(2)->create(['technician_id' => $busy->id, 'status' => 'open']);
        Ticket::factory()->create(['technician_id' => $busy->id, 'status' => 'in_progress']);
        Ticket::factory()->create([
            'technician_id' => $busy->id,
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);
        // Closed after resolving this month still counts as resolved.
        Ticket::factory()->create([
            'technician_id' => $busy->id,
            'status' => 'closed',
            'resolved_at' => now(),
        ]);
        // Resolved last month does not count for this month.
        Ticket::factory()->create([
            'technician_id' => $busy->id,
            'status' => 'resolved',
            'resolved_at' => now()->subMonth(),
        ]);
        Subscription::factory()->count(2)->create(['technician_id' => $busy->id]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Technician workload');
        $response->assertViewHas('technician_workload', function ($shown) use ($busy, $quiet) {
            $first = $shown->first();
            $second = $shown->last();

            return $first->is($busy)
                && $first->open_tickets_count === 3
                && $first->resolved_this_month_count === 2
                && $first->installs_count === 2
                && $second->is($quiet)
                && $second->open_tickets_count === 0;
        });
    }

    public function test_technician_workload_excludes_inactive_technicians_and_other_roles(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'The Admin']);
        $active = User::factory()->technician()->create(['name' => 'Active Technician']);
        User::factory()->technician()->create(['name' => 'Gone Technician', 'is_active' => false]);
        User::factory()->customer()->create(['name' => 'A Customer']);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertViewHas('technician_workload', fn ($shown) => $shown->count() === 1
            && $shown->first()->is($active));
        $response->assertDontSee('Gone Technician');
    }

    public function test_package_popularity_counts_only_active_subscriptions(): void
    {
        $admin = User::factory()->admin()->create();
        $popular = Package::factory()->create(['name' => 'Popular 50 Mbps']);
        $legacy = Package::factory()->inactive()->create(['name' => 'Legacy 10 Mbps']);
        $empty = Package::factory()->create(['name' => 'Empty 100 Mbps']);

        Subscription::factory()->count(3)->create(['package_id' => $popular->id, 'status' => 'active']);
        Subscription::factory()->create(['package_id' => $popular->id, 'status' => 'cancelled']);
        // A deactivated package can still serve active subscriptions;
        // it stays listed so the counts add up to the active total.
        Subscription::factory()->create(['package_id' => $legacy->id, 'status' => 'active']);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Package popularity');
        $response->assertViewHas('package_popularity', function ($shown) use ($popular, $legacy, $empty) {
            return $shown->count() === 3
                && $shown->first()->is($popular)
                && $shown->first()->active_subscriptions_count === 3
                && $shown[1]->is($legacy)
                && $shown[1]->active_subscriptions_count === 1
                && $shown->last()->is($empty)
                && $shown->last()->active_subscriptions_count === 0;
        });
    }

    public function test_widgets_are_empty_but_present_on_a_fresh_install(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('No overdue bills');
        $response->assertSee('Every open ticket has a technician');
        $response->assertSee('No active technicians yet');
        $response->assertSee('No packages yet');
        $response->assertViewHas('stats', fn (array $stats) => $stats['overdue_payments'] === 0
            && (int) $stats['overdue_amount'] === 0
            && $stats['unassigned_tickets'] === 0);
    }

    public function test_non_admin_dashboards_do_not_receive_the_widgets(): void
    {
        $technician = User::factory()->technician()->create();
        Payment::factory()->create(['period_end' => today()->subMonth()->toDateString()]);

        $response = $this->actingAs($technician)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Overdue bills');
        $response->assertDontSee('Technician workload');
        $response->assertViewHas('overdue_payments', fn ($shown) => $shown === null);
        $response->assertViewHas('technician_workload', fn ($shown) => $shown === null);
    }
}
