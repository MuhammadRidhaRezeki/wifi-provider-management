<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Subscription;
use App\Support\CsvExport;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    /**
     * Payment list, role-scoped like tickets: admins see every bill,
     * customers see only their own. Search by customer name/phone,
     * filter by status and payment method.
     */
    public function index(Request $request): View
    {
        $payments = $this->filteredQuery($request)
            ->paginate(10)
            ->withQueryString();

        return view('payments.index', [
            'payments' => $payments,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'method' => $request->string('method')->toString(),
        ]);
    }

    /**
     * CSV of every bill matching the list filters (admin only, not
     * just the current page) — the bookkeeping hand-off file.
     */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filteredQuery($request)
            ->lazy()
            ->map(fn (Payment $payment) => [
                $payment->id,
                $payment->reference,
                $payment->customer?->name,
                $payment->customer?->phone,
                $payment->subscription?->package?->name,
                $payment->amount,
                $payment->payment_method,
                $payment->status,
                $payment->period_start?->toDateString(),
                $payment->period_end?->toDateString(),
                $payment->paid_at?->toDateTimeString(),
            ]);

        return CsvExport::download(
            'payments-'.now()->toDateString().'.csv',
            ['ID', 'Reference', 'Customer', 'Phone', 'Package', 'Amount (IDR)', 'Method', 'Status', 'Period start', 'Period end', 'Paid at'],
            $rows,
        );
    }

    /**
     * The list query shared by the index page and the CSV export,
     * role scoping included, so the export always matches what the
     * admin filtered on screen.
     */
    private function filteredQuery(Request $request): Builder
    {
        $user = auth()->user();

        return Payment::query()
            ->when($user->isCustomer(), function ($query) use ($user) {
                $customerId = Customer::where('user_id', $user->id)->value('id');

                $query->where('customer_id', $customerId);
            })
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
            ->when($request->filled('method'), function ($query) use ($request) {
                $query->where('payment_method', $request->string('method'));
            })
            ->with(['customer', 'subscription.package'])
            ->latest();
    }

    /**
     * Bill form (admin). Defaults come from the selected subscription:
     * the amount is the package's monthly price and the period is the
     * month right after the latest billed period, so a new bill never
     * starts mid-period by accident.
     */
    public function create(Request $request): View
    {
        $subscriptions = Subscription::active()
            ->with(['customer', 'package'])
            ->orderBy('customer_id')
            ->get();

        $selected = $subscriptions->firstWhere(
            'id',
            (int) $request->query('subscription', $subscriptions->first()?->id ?? 0)
        ) ?? $subscriptions->first();

        $defaults = $selected ? $this->nextPeriod($selected) : null;

        return view('payments.create', [
            'subscriptions' => $subscriptions,
            'selected' => $selected,
            'defaults' => $defaults,
            'payment' => new Payment([
                'amount' => $defaults['amount'] ?? null,
                'payment_method' => $selected?->payments()->latest()->first()?->payment_method ?? 'cash',
                'period_start' => $defaults['start'] ?? null,
                'period_end' => $defaults['end'] ?? null,
            ]),
        ]);
    }

    /**
     * Store a manually entered bill (admin). A bill may not overlap
     * another bill for the same subscription — that is what would
     * double-charge a customer for one month.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $subscription = Subscription::findOrFail($data['subscription_id']);

        if ($this->overlapsExistingBill($subscription, $data['period_start'], $data['period_end'])) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['period_start' => 'This subscription already has a bill covering part of this period.']);
        }

        $payment = Payment::create([
            'subscription_id' => $subscription->id,
            'customer_id' => $subscription->customer_id,
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'status' => 'pending',
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
        ]);

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Bill for {$subscription->customer->name} created ({$payment->formatted_amount}).");
    }

    /**
     * Receipt (admin: any bill; customer: only their own — enforced
     * here because the route is shared, like tickets).
     */
    public function show(Payment $payment): View
    {
        $user = auth()->user();

        if ($user->isCustomer()) {
            $customerId = Customer::where('user_id', $user->id)->value('id');

            if ($payment->customer_id !== $customerId) {
                abort(403, 'You do not have access to this page.');
            }
        }

        $payment->load(['customer', 'subscription.package']);

        return view('payments.show', ['payment' => $payment]);
    }

    /**
     * Generate the next bill for a subscription (admin): one month,
     * priced at the package's monthly price, starting the day after
     * the latest billed period ends. Refuses while an earlier bill is
     * still unpaid, so a double-click (or a hasty admin) cannot stack
     * two months of bills on a customer who has not paid the first.
     */
    public function generate(Subscription $subscription): RedirectResponse
    {
        if ($subscription->payments()->pending()->exists()) {
            return redirect()
                ->route('subscriptions.show', $subscription)
                ->with('error', 'This subscription already has an unpaid bill. Record it as paid before generating the next one.');
        }

        $period = $this->nextPeriod($subscription);

        if ($this->overlapsExistingBill($subscription, $period['start'], $period['end'])) {
            return redirect()
                ->route('subscriptions.show', $subscription)
                ->with('error', 'The next billing period is already billed for this subscription.');
        }

        $payment = Payment::create([
            'subscription_id' => $subscription->id,
            'customer_id' => $subscription->customer_id,
            'amount' => $period['amount'],
            'payment_method' => $subscription->payments()->latest()->first()?->payment_method ?? 'cash',
            'status' => 'pending',
            'period_start' => $period['start'],
            'period_end' => $period['end'],
        ]);

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Next bill generated: {$payment->formatted_amount} for {$period['start']->format('d M Y')} – {$period['end']->format('d M Y')}.");
    }

    /**
     * Record a bill as paid (admin). Only a pending bill can be paid;
     * paying stamps the time and gives the bill its invoice reference
     * (INV-00001) when it does not have one yet.
     */
    public function markPaid(Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'pending') {
            return redirect()
                ->route('payments.show', $payment)
                ->with('error', "Only a pending bill can be marked as paid (this one is {$payment->status}).");
        }

        if ($payment->reference === null) {
            $payment->reference = 'INV-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);
        }

        $payment->markPaid();

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Payment {$payment->reference} recorded as paid.");
    }

    /**
     * Revenue report (admin): money in this month, what is still
     * outstanding, paid totals per month for the last six months, and
     * paid totals by payment method.
     */
    public function report(): View
    {
        $monthly = collect(range(5, 0))->map(function (int $monthsAgo) {
            $month = now()->subMonths($monthsAgo);

            return [
                'label' => $month->format('M Y'),
                'total' => Payment::paid()
                    ->whereMonth('paid_at', $month->month)
                    ->whereYear('paid_at', $month->year)
                    ->sum('amount'),
            ];
        });

        $byMethod = Payment::paid()
            ->selectRaw('payment_method, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get();

        return view('payments.report', [
            'revenue_this_month' => Payment::paid()
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('amount'),
            'pending_total' => Payment::pending()->sum('amount'),
            'pending_count' => Payment::pending()->count(),
            'failed_count' => Payment::where('status', 'failed')->count(),
            'monthly' => $monthly,
            'by_method' => $byMethod,
        ]);
    }

    /**
     * The next unbilled month for a subscription: the day after the
     * latest billed period ends (or the subscription start date when
     * nothing is billed yet), running for one calendar month.
     *
     * @return array{start: Carbon, end: Carbon, amount: int|null}
     */
    private function nextPeriod(Subscription $subscription): array
    {
        $latest = $subscription->payments()->latest('period_end')->first();

        $start = $latest?->period_end
            ? Carbon::parse($latest->period_end)->addDay()->startOfDay()
            : Carbon::parse($subscription->start_date)->startOfDay();

        return [
            'start' => $start,
            'end' => $start->copy()->addMonth()->subDay(),
            'amount' => $subscription->monthly_price,
        ];
    }

    /**
     * True when the subscription already has a bill whose period
     * overlaps the given range.
     */
    private function overlapsExistingBill(Subscription $subscription, mixed $start, mixed $end): bool
    {
        return $subscription->payments()
            ->where('period_start', '<=', $end)
            ->where('period_end', '>=', $start)
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'subscription_id' => ['required', 'exists:subscriptions,id'],
            'amount' => ['required', 'integer', 'min:0'],
            'payment_method' => ['required', 'in:'.implode(',', Payment::METHODS)],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);
    }
}
