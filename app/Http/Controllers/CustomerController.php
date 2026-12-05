<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Customer list for admins, with search and a status filter.
     */
    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('phone', 'like', $search)
                        ->orWhere('email', 'like', $search);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->with('activeSubscription.package')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ]);
    }

    public function create(): View
    {
        return view('customers.create', ['customer' => new Customer()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($this->validatedData($request));

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Customer {$customer->name} created.");
    }

    /**
     * Customer detail for admins: profile, active subscription,
     * recent payments and tickets.
     */
    public function show(Customer $customer): View
    {
        $customer->load([
            'activeSubscription.package',
            'subscriptions.package',
        ]);

        return view('customers.show', [
            'customer' => $customer,
            'payments' => $customer->payments()->latest()->take(5)->get(),
            'tickets' => $customer->tickets()->latest()->take(5)->get(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validatedData($request));

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Customer {$customer->name} updated.");
    }

    /**
     * Delete a customer. Refused while an active subscription exists,
     * so billing history is never orphaned by accident.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->activeSubscription()->exists()) {
            return redirect()
                ->route('customers.show', $customer)
                ->with('error', "Cannot delete {$customer->name}: they have an active subscription.");
        }

        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('success', "Customer {$customer->name} deleted.");
    }

    /**
     * The signed-in customer's own profile page: their details, active
     * subscription, recent payments and tickets. Customers never see
     * anyone else's data — the profile is resolved from their login.
     */
    public function profile(): View
    {
        $customer = Customer::where('user_id', auth()->id())->first();

        if ($customer !== null) {
            $customer->load(['activeSubscription.package', 'user']);
        }

        return view('customers.profile', [
            'customer' => $customer,
            'subscription' => $customer?->activeSubscription,
            'payments' => $customer
                ? $customer->payments()->with('subscription.package')->latest()->take(5)->get()
                : collect(),
            'tickets' => $customer
                ? $customer->tickets()->latest()->take(5)->get()
                : collect(),
        ]);
    }

    /**
     * Shared validation for create and update. The phone number is the
     * customer identifier the admin team actually uses in the field, so
     * it stays required; email and ID card number are optional because
     * walk-in customers may have neither on file.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string'],
            'id_card_number' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:'.implode(',', Customer::STATUSES)],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
