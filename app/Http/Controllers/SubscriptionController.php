<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    /**
     * Subscription list for admins, with a status filter, a customer
     * search and an "expiring soon" view (the same 14-day window the
     * admin dashboard and the daily reminder command use).
     */
    public function index(Request $request): View
    {
        $subscriptions = Subscription::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';

                $query->whereHas('customer', function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('phone', 'like', $search);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->boolean('expiring'), function ($query) {
                $query->expiringSoon(14);
            })
            ->with(['customer', 'package'])
            ->when(
                $request->boolean('expiring'),
                fn ($query) => $query->orderBy('end_date'),
                fn ($query) => $query->latest()
            )
            ->paginate(10)
            ->withQueryString();

        return view('subscriptions.index', [
            'subscriptions' => $subscriptions,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'expiring' => $request->boolean('expiring'),
        ]);
    }

    public function create(): View
    {
        return view('subscriptions.create', array_merge(
            ['subscription' => new Subscription()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        if ($this->hasOtherActiveSubscription($data['customer_id'])) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['customer_id' => 'This customer already has an active subscription. Renew or cancel it first.']);
        }

        $subscription = Subscription::create($data);

        return redirect()
            ->route('subscriptions.show', $subscription)
            ->with('success', "Subscription for {$subscription->customer->name} created.");
    }

    /**
     * Subscription detail for admins: customer, package, dates, the
     * installing technician, recent payments and tickets.
     */
    public function show(Subscription $subscription): View
    {
        $subscription->load(['customer', 'package', 'technician']);

        return view('subscriptions.show', [
            'subscription' => $subscription,
            'payments' => $subscription->payments()->latest()->take(5)->get(),
            'tickets' => $subscription->tickets()->latest()->take(5)->get(),
        ]);
    }

    public function edit(Subscription $subscription): View
    {
        return view('subscriptions.edit', array_merge(
            ['subscription' => $subscription],
            $this->formOptions()
        ));
    }

    public function update(Request $request, Subscription $subscription): RedirectResponse
    {
        $data = $this->validatedData($request, $subscription);

        if (($data['status'] ?? null) === 'active'
            && $this->hasOtherActiveSubscription($data['customer_id'], $subscription->id)) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['customer_id' => 'This customer already has another active subscription. Renew or cancel it first.']);
        }

        $subscription->update($data);

        return redirect()
            ->route('subscriptions.show', $subscription)
            ->with('success', "Subscription for {$subscription->customer->name} updated.");
    }

    /**
     * Renew a subscription by one month from its current end date — or
     * from today when it already ended. A cancelled subscription cannot
     * be renewed; the customer needs a new subscription instead, so the
     * cancellation stays an explicit, auditable decision.
     */
    public function renew(Subscription $subscription): RedirectResponse
    {
        if ($subscription->status === 'cancelled') {
            return redirect()
                ->route('subscriptions.show', $subscription)
                ->with('error', 'A cancelled subscription cannot be renewed. Create a new subscription instead.');
        }

        $base = $subscription->end_date && $subscription->end_date->isFuture()
            ? $subscription->end_date
            : now()->toImmutable()->startOfDay();

        $subscription->update([
            'end_date' => $base->copy()->addMonth(),
            'status' => 'active',
        ]);

        return redirect()
            ->route('subscriptions.show', $subscription)
            ->with('success', "Subscription renewed until {$subscription->end_date->format('d M Y')}.");
    }

    /**
     * Cancel a subscription. The record stays (billing and ticket
     * history point at it); only its status changes.
     */
    public function cancel(Subscription $subscription): RedirectResponse
    {
        if ($subscription->status === 'cancelled') {
            return redirect()
                ->route('subscriptions.show', $subscription)
                ->with('error', 'This subscription is already cancelled.');
        }

        $subscription->update(['status' => 'cancelled']);

        return redirect()
            ->route('subscriptions.show', $subscription)
            ->with('success', "Subscription for {$subscription->customer->name} cancelled.");
    }

    /**
     * One customer, one active subscription: a second active plan would
     * double-bill them. Paused, expired and cancelled subscriptions do
     * not count.
     */
    private function hasOtherActiveSubscription(int $customerId, ?int $exceptId = null): bool
    {
        return Subscription::query()
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists();
    }

    /**
     * Select options for the create/edit forms: only active customers
     * can take a new subscription, only active packages can be sold,
     * and only technicians can be assigned as installer.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'customers' => Customer::active()->orderBy('name')->get(),
            'packages' => Package::active()->orderBy('speed_mbps')->get(),
            'technicians' => User::where('role', 'technician')->orderBy('name')->get(),
        ];
    }

    /**
     * Shared validation for create and update. A new subscription can
     * only be sold on an active package; the end date must not precede
     * the start date.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Subscription $subscription = null): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'package_id' => [
                'required',
                Rule::exists('packages', 'id')->where('is_active', true),
            ],
            'technician_id' => ['nullable', 'exists:users,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:'.implode(',', Subscription::STATUSES)],
            'installation_fee' => ['required', 'integer', 'min:0'],
            'installation_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
