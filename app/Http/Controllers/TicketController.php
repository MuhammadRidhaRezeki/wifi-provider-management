<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    /**
     * Self-service guard (Slice 9): a customer may keep at most this
     * many tickets open at once, so one account cannot flood the
     * queue. Resolved/closed tickets do not count.
     */
    public const MAX_OPEN_TICKETS_PER_CUSTOMER = 3;

    /**
     * Ticket list, scoped by role and ordered open-first by priority:
     *
     * - Admin sees every ticket.
     * - Technician sees only the tickets assigned to them.
     * - Customer sees only their own tickets.
     *
     * Filters: title/customer search, status, category, priority.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Ticket::query()->with(['customer', 'subscription.package', 'technician']);

        if ($user->isTechnician()) {
            $query->where('technician_id', $user->id);
        } elseif ($user->isCustomer()) {
            $customerId = Customer::where('user_id', $user->id)->value('id');
            // A customer login without a linked profile sees nothing.
            $query->where('customer_id', $customerId);
        }

        $tickets = $query
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';

                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', $search)
                        ->orWhereHas('customer', function ($query) use ($search) {
                            $query->where('name', 'like', $search)
                                ->orWhere('phone', 'like', $search);
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category', $request->string('category'));
            })
            ->when($request->filled('priority'), function ($query) use ($request) {
                $query->where('priority', $request->string('priority'));
            })
            ->orderByRaw("CASE WHEN status IN ('open', 'in_progress') THEN 0 ELSE 1 END")
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'category' => $request->string('category')->toString(),
            'priority' => $request->string('priority')->toString(),
        ]);
    }

    public function create(): View
    {
        return view('tickets.create', array_merge(
            ['ticket' => new Ticket()],
            $this->formOptions()
        ));
    }

    /**
     * Tickets are reported to the admin (phone, walk-in) and entered
     * here. A new ticket always starts `open`; the status only moves
     * through the workflow actions (start / resolve / close / reopen),
     * never through the edit form, so the history stays explicit.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        if (! $this->subscriptionBelongsToCustomer($data)) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['subscription_id' => 'That subscription does not belong to the selected customer.']);
        }

        $ticket = Ticket::create($data);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} reported for {$ticket->customer->name}.");
    }

    /**
     * Ticket detail for whoever may see it: admin (any ticket),
     * the assigned technician, or the customer it belongs to.
     */
    public function show(Ticket $ticket): View
    {
        $this->ensureCanView($ticket);

        return view('tickets.show', [
            'ticket' => $ticket->load(['customer', 'subscription.package', 'technician']),
            'technicians' => User::where('role', 'technician')->orderBy('name')->get(),
        ]);
    }

    public function edit(Ticket $ticket): View
    {
        return view('tickets.edit', array_merge(
            ['ticket' => $ticket],
            $this->formOptions()
        ));
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $this->validatedData($request, $ticket);

        if (! $this->subscriptionBelongsToCustomer($data)) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['subscription_id' => 'That subscription does not belong to the selected customer.']);
        }

        $ticket->update($data);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} updated.");
    }

    /**
     * Assign (or re-assign) a technician. Admin only; the status does
     * not change — the technician starts the ticket explicitly.
     */
    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'technician_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'technician'),
            ],
        ]);

        $ticket->update(['technician_id' => $data['technician_id']]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} assigned to {$ticket->technician->name}.");
    }

    /**
     * Start work on an open ticket. The admin can start any ticket;
     * a technician can only start one assigned to them.
     */
    public function start(Ticket $ticket): RedirectResponse
    {
        $this->ensureCanManage($ticket);

        if ($ticket->status !== 'open') {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('error', 'Only an open ticket can be started.');
        }

        $ticket->update(['status' => 'in_progress']);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} is now in progress.");
    }

    /**
     * Resolve an open or in-progress ticket. The admin can resolve
     * any ticket; a technician can only resolve one assigned to them.
     * The resolution time is stamped by the model.
     */
    public function resolve(Ticket $ticket): RedirectResponse
    {
        $this->ensureCanManage($ticket);

        if (! in_array($ticket->status, ['open', 'in_progress'], true)) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('error', 'Only an open or in-progress ticket can be resolved.');
        }

        $ticket->markResolved();

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} resolved.");
    }

    /**
     * Close a resolved ticket. Admin only — closing is the admin's
     * confirmation that the customer is satisfied.
     */
    public function close(Ticket $ticket): RedirectResponse
    {
        if ($ticket->status !== 'resolved') {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('error', 'Only a resolved ticket can be closed.');
        }

        $ticket->update(['status' => 'closed']);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} closed.");
    }

    /**
     * Reopen a resolved or closed ticket, e.g. when the problem comes
     * back. Admin only; the resolution timestamp is cleared and the
     * assigned technician stays on the ticket.
     */
    public function reopen(Ticket $ticket): RedirectResponse
    {
        if (! in_array($ticket->status, ['resolved', 'closed'], true)) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('error', 'Only a resolved or closed ticket can be reopened.');
        }

        $ticket->update(['status' => 'open', 'resolved_at' => null]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} reopened.");
    }

    /**
     * Slice 9 — customer self-service: report a problem without
     * phoning the office. The customer is resolved from the login,
     * never from the request, so a forged customer_id in the form
     * cannot file a ticket for somebody else.
     */
    public function createOwn(): View|RedirectResponse
    {
        $customer = $this->ownActiveCustomer();

        if (! $customer) {
            return redirect()
                ->route('tickets.index')
                ->with('error', 'Your login is not linked to an active customer profile yet — please contact the office to report a problem.');
        }

        return view('tickets.create-own', [
            'customer' => $customer,
            'subscriptions' => $customer->subscriptions()
                ->where('status', 'active')
                ->with('package')
                ->latest()
                ->get(),
            'openCount' => $customer->tickets()->open()->count(),
            'maxOpen' => self::MAX_OPEN_TICKETS_PER_CUSTOMER,
        ]);
    }

    /**
     * Store a self-reported ticket. Deliberately narrower than the
     * admin form: no customer picker, no technician assignment, and
     * no self-declared "urgent" — the admin triages urgency and
     * assignment after the ticket lands in the unassigned queue.
     * A linked subscription must be the customer's own and active.
     */
    public function storeOwn(Request $request): RedirectResponse
    {
        $customer = $this->ownActiveCustomer();

        if (! $customer) {
            return redirect()
                ->route('tickets.index')
                ->with('error', 'Your login is not linked to an active customer profile yet — please contact the office to report a problem.');
        }

        $data = $request->validate([
            'subscription_id' => [
                'nullable',
                Rule::exists('subscriptions', 'id')
                    ->where('customer_id', $customer->id)
                    ->where('status', 'active'),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'in:'.implode(',', Ticket::CATEGORIES)],
            'priority' => ['required', 'in:low,medium,high'],
        ], [
            'subscription_id.exists' => 'That subscription is not one of your active subscriptions.',
            'priority.in' => 'Please pick low, medium, or high — the office will raise it to urgent if needed.',
        ]);

        if ($customer->tickets()->open()->count() >= self::MAX_OPEN_TICKETS_PER_CUSTOMER) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['title' => 'You already have '.self::MAX_OPEN_TICKETS_PER_CUSTOMER.' open tickets. Please wait for one to be resolved, or call the office if this is urgent.']);
        }

        $ticket = Ticket::create(array_merge($data, [
            'customer_id' => $customer->id,
            'technician_id' => null,
        ]));

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} reported. The office will assign a technician.");
    }

    /**
     * Slice 9 — a customer whose problem came back can reopen their
     * own resolved/closed ticket instead of filing a duplicate.
     * Other customers' tickets are a 403, and an already-open ticket
     * is refused. The assigned technician stays on the ticket.
     */
    public function reopenOwn(Ticket $ticket): RedirectResponse
    {
        $customer = Customer::where('user_id', auth()->id())->first();

        if (! $customer || $ticket->customer_id !== $customer->id) {
            abort(403, 'You can only reopen your own tickets.');
        }

        if (! in_array($ticket->status, ['resolved', 'closed'], true)) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('error', 'Only a resolved or closed ticket can be reopened.');
        }

        $ticket->update(['status' => 'open', 'resolved_at' => null]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} reopened — sorry the problem is back.");
    }

    /**
     * The active customer profile linked to the signed-in login, if
     * any. Self-registered logins have none until the office links
     * them, and a suspended/inactive profile cannot self-report.
     */
    private function ownActiveCustomer(): ?Customer
    {
        return Customer::where('user_id', auth()->id())
            ->where('status', 'active')
            ->first();
    }

    /**
     * A ticket may only be viewed by the admin, its assigned
     * technician, or the customer it belongs to.
     */
    private function ensureCanView(Ticket $ticket): void
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return;
        }

        if ($user->isTechnician() && $ticket->technician_id === $user->id) {
            return;
        }

        if ($user->isCustomer()
            && $ticket->customer_id === Customer::where('user_id', $user->id)->value('id')) {
            return;
        }

        abort(403, 'You are not allowed to view this ticket.');
    }

    /**
     * Only the admin and the assigned technician may move a ticket
     * through its workflow. Customers watch their own tickets and
     * may reopen one that came back (Slice 9), nothing more.
     */
    private function ensureCanManage(Ticket $ticket): void
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return;
        }

        if ($user->isTechnician() && $ticket->technician_id === $user->id) {
            return;
        }

        abort(403, 'Only the admin or the assigned technician can do that.');
    }

    /**
     * Select options for the create/edit forms: only active customers
     * can report a ticket, only active subscriptions can be linked,
     * and only technicians can be assigned.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'customers' => Customer::active()->orderBy('name')->get(),
            'subscriptions' => Subscription::active()
                ->with(['customer', 'package'])
                ->orderBy('customer_id')
                ->get(),
            'technicians' => User::where('role', 'technician')->orderBy('name')->get(),
        ];
    }

    /**
     * Shared validation for create and update. Status is deliberately
     * not accepted here — it only moves through the workflow actions.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Ticket $ticket = null): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'subscription_id' => ['nullable', 'exists:subscriptions,id'],
            'technician_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'technician'),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'in:'.implode(',', Ticket::CATEGORIES)],
            'priority' => ['required', 'in:'.implode(',', Ticket::PRIORITIES)],
        ]);
    }

    /**
     * A linked subscription must belong to the ticket's customer —
     * otherwise the ticket would point at another customer's service.
     *
     * @param  array<string, mixed>  $data
     */
    private function subscriptionBelongsToCustomer(array $data): bool
    {
        if (empty($data['subscription_id'])) {
            return true;
        }

        return Subscription::query()
            ->where('id', $data['subscription_id'])
            ->where('customer_id', $data['customer_id'])
            ->exists();
    }
}
