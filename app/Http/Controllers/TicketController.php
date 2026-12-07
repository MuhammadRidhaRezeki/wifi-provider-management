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
     * through its workflow. Customers can watch their own tickets,
     * never act on them.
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
