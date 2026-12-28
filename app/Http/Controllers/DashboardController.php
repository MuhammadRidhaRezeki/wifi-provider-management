<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Role-aware dashboard.
     *
     * - Admin sees business-wide stats, recent tickets, subscriptions
     *   expiring soon, and the Slice 8 operations widgets: overdue
     *   bills, unassigned tickets, technician workload and package
     *   popularity.
     * - Technician sees tickets assigned to them and their installs.
     * - Customer sees their own subscription, payments and tickets.
     */
    public function index(): View
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            $overdue = Payment::overdue();

            return view('dashboard', [
                'stats' => [
                    'customers' => Customer::active()->count(),
                    'subscriptions' => Subscription::active()->count(),
                    'open_tickets' => Ticket::open()->count(),
                    'revenue_this_month' => Payment::paid()
                        ->whereMonth('paid_at', now()->month)
                        ->whereYear('paid_at', now()->year)
                        ->sum('amount'),
                    'overdue_payments' => (clone $overdue)->count(),
                    'overdue_amount' => (clone $overdue)->sum('amount'),
                    'unassigned_tickets' => Ticket::unassigned()->count(),
                ],
                'recent_tickets' => Ticket::with(['customer', 'technician'])
                    ->latest()
                    ->take(5)
                    ->get(),
                'expiring_subscriptions' => Subscription::with(['customer', 'package'])
                    ->expiringSoon(14)
                    ->orderBy('end_date')
                    ->take(5)
                    ->get(),
                // Oldest unpaid period first: chase these customers first.
                'overdue_payments' => Payment::overdue()
                    ->with('customer')
                    ->orderBy('period_end')
                    ->take(5)
                    ->get(),
                // Highest priority first, same ordering as the
                // technician queue, so urgent work surfaces first.
                'unassigned_tickets' => Ticket::unassigned()
                    ->with('customer')
                    ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
                    ->oldest()
                    ->take(5)
                    ->get(),
                // Only active technicians can take new work, so
                // deactivated accounts are left out of the workload
                // table. Resolved-this-month counts closed tickets
                // too: closing keeps the resolution timestamp, while
                // reopening clears it.
                'technician_workload' => User::query()
                    ->where('role', 'technician')
                    ->where('is_active', true)
                    ->withCount([
                        'assignedTickets as open_tickets_count' => fn ($query) => $query
                            ->whereIn('status', ['open', 'in_progress']),
                        'assignedTickets as resolved_this_month_count' => fn ($query) => $query
                            ->whereIn('status', ['resolved', 'closed'])
                            ->whereMonth('resolved_at', now()->month)
                            ->whereYear('resolved_at', now()->year),
                        'installedSubscriptions as installs_count',
                    ])
                    ->orderByDesc('open_tickets_count')
                    ->orderBy('name')
                    ->get(),
                // Every package is listed, including deactivated ones
                // that still serve active subscriptions, so the counts
                // always add up to the active-subscription total.
                'package_popularity' => Package::query()
                    ->withCount([
                        'subscriptions as active_subscriptions_count' => fn ($query) => $query
                            ->where('status', 'active'),
                    ])
                    ->orderByDesc('active_subscriptions_count')
                    ->orderBy('name')
                    ->get(),
                'my_tickets' => null,
                'my_subscription' => null,
                'my_payments' => null,
            ]);
        }

        if ($user->isTechnician()) {
            return view('dashboard', [
                'stats' => [
                    'assigned_open_tickets' => $user->assignedTickets()->open()->count(),
                    'assigned_resolved_tickets' => $user->assignedTickets()->where('status', 'resolved')->count(),
                    'installs' => $user->installedSubscriptions()->count(),
                ],
                'recent_tickets' => null,
                'expiring_subscriptions' => null,
                'overdue_payments' => null,
                'unassigned_tickets' => null,
                'technician_workload' => null,
                'package_popularity' => null,
                'my_tickets' => $user->assignedTickets()
                    ->with(['customer', 'subscription'])
                    ->open()
                    ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
                    ->take(10)
                    ->get(),
                'my_subscription' => null,
                'my_payments' => null,
            ]);
        }

        // Customer role: everything is scoped to their own profile.
        $customer = Customer::where('user_id', $user->id)->first();
        $subscription = $customer?->activeSubscription;

        return view('dashboard', [
            'stats' => [
                'subscription_status' => $subscription?->status,
                'package' => $subscription?->package?->name,
                'pending_payments' => $customer
                    ? Payment::pending()->where('customer_id', $customer->id)->count()
                    : 0,
                'open_tickets' => $customer
                    ? Ticket::open()->where('customer_id', $customer->id)->count()
                    : 0,
            ],
            'recent_tickets' => null,
            'expiring_subscriptions' => null,
            'overdue_payments' => null,
            'unassigned_tickets' => null,
            'technician_workload' => null,
            'package_popularity' => null,
            'my_tickets' => $customer
                ? $customer->tickets()->latest()->take(5)->get()
                : collect(),
            'my_subscription' => $subscription,
            'my_payments' => $customer
                ? $customer->payments()->with('subscription.package')->latest()->take(5)->get()
                : collect(),
        ]);
    }
}
