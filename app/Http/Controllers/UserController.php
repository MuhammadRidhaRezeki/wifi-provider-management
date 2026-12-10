<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    /**
     * User list for admins, with search and a role filter.
     */
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search);
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->string('role'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('is_active', $request->string('status') === 'active');
            })
            ->withCount(['customers', 'assignedTickets', 'installedSubscriptions'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $request->string('search')->toString(),
            'role' => $request->string('role')->toString(),
            'status' => $request->string('status')->toString(),
        ]);
    }

    public function create(): View
    {
        return view('users.create', ['user' => new User(['role' => 'technician'])]);
    }

    /**
     * Admins create the staff accounts self-registration cannot:
     * technicians and extra admins. Customer accounts are still
     * created by self-registration.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = User::create($this->validatedData($request, isCreate: true));

        return redirect()
            ->route('users.show', $user)
            ->with('success', "User {$user->name} created.");
    }

    /**
     * User detail for admins: account, linked customer profile,
     * assigned tickets and installed subscriptions.
     */
    public function show(User $user): View
    {
        $user->load(['customers.activeSubscription.package', 'assignedTickets.customer', 'installedSubscriptions.customer']);

        return view('users.show', [
            'user' => $user,
            'openTickets' => $user->assignedTickets()->open()->count(),
            'activeInstalls' => $user->installedSubscriptions()->where('status', 'active')->count(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('users.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validatedData($request, user: $user);

        if ($this->roleChangeBlocked($user, $data['role'] ?? $user->role)) {
            return redirect()
                ->route('users.edit', $user)
                ->with('error', 'This is the last admin account — change its role only after promoting another user to admin.');
        }

        $user->update($data);

        return redirect()
            ->route('users.show', $user)
            ->with('success', "User {$user->name} updated.");
    }

    /**
     * Activate or deactivate a login account. Deactivated users cannot
     * sign in (see AuthController). An admin can never deactivate
     * themselves or the last remaining admin.
     */
    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return redirect()
                ->route('users.show', $user)
                ->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->is_active && $user->isAdmin() && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            return redirect()
                ->route('users.show', $user)
                ->with('error', 'This is the last active admin — deactivate it only after activating another admin.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $state = $user->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('users.show', $user)
            ->with('success', "User {$user->name} {$state}.");
    }

    /**
     * Delete a user. Refused while the account still owns live work,
     * so history is never orphaned by accident: open assigned
     * tickets, active installed subscriptions, or a linked customer
     * profile. An admin can never delete themselves or the last admin.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return redirect()
                ->route('users.show', $user)
                ->with('error', 'You cannot delete your own account.');
        }

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return redirect()
                ->route('users.show', $user)
                ->with('error', 'This is the last admin account — delete it only after creating another admin.');
        }

        if ($user->assignedTickets()->open()->exists()) {
            return redirect()
                ->route('users.show', $user)
                ->with('error', "Cannot delete {$user->name}: they still have open assigned tickets.");
        }

        if ($user->installedSubscriptions()->where('status', 'active')->exists()) {
            return redirect()
                ->route('users.show', $user)
                ->with('error', "Cannot delete {$user->name}: they still have active installed subscriptions.");
        }

        if ($user->customers()->exists()) {
            return redirect()
                ->route('users.show', $user)
                ->with('error', "Cannot delete {$user->name}: the account is linked to a customer profile.");
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "User {$user->name} deleted.");
    }

    /**
     * A role change is blocked when it would leave the system without
     * an admin: demoting the last admin, or an admin changing their own
     * role away from admin.
     */
    private function roleChangeBlocked(User $user, string $newRole): bool
    {
        if ($newRole === 'admin' || ! $user->isAdmin()) {
            return false;
        }

        if ($user->is(auth()->user())) {
            return true;
        }

        return User::where('role', 'admin')->count() <= 1;
    }

    /**
     * Shared validation for create and update. On update the password
     * is optional (leave it blank to keep the current one) and the
     * email uniqueness check ignores this user.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, bool $isCreate = false, ?User $user = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:'.implode(',', User::ROLES)],
            'password' => [$isCreate ? 'required' : 'nullable', 'string', 'confirmed', Password::min(8)],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        return $validated;
    }
}
