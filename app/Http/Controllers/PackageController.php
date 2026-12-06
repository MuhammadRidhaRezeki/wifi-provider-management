<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    /**
     * Package list for admins, with search and an active filter.
     */
    public function index(Request $request): View
    {
        $packages = Package::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('description', 'like', $search);
                });
            })
            ->when($request->filled('active'), function ($query) use ($request) {
                $query->where('is_active', $request->string('active') === '1');
            })
            ->withCount(['subscriptions as active_subscriptions_count' => function ($query) {
                $query->where('status', 'active');
            }])
            ->orderBy('speed_mbps')
            ->paginate(10)
            ->withQueryString();

        return view('packages.index', [
            'packages' => $packages,
            'search' => $request->string('search')->toString(),
            'active' => $request->string('active')->toString(),
        ]);
    }

    public function create(): View
    {
        return view('packages.create', ['package' => new Package()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $package = Package::create($this->validatedData($request));

        return redirect()
            ->route('packages.show', $package)
            ->with('success', "Package {$package->name} created.");
    }

    /**
     * Package detail for admins: plan, price, active subscriptions
     * and recent subscribers.
     */
    public function show(Package $package): View
    {
        $package->loadCount(['subscriptions as active_subscriptions_count' => function ($query) {
            $query->where('status', 'active');
        }]);

        return view('packages.show', [
            'package' => $package,
            'subscriptions' => $package->subscriptions()
                ->with('customer')
                ->latest()
                ->take(10)
                ->get(),
        ]);
    }

    public function edit(Package $package): View
    {
        return view('packages.edit', ['package' => $package]);
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $package->update($this->validatedData($request));

        return redirect()
            ->route('packages.show', $package)
            ->with('success', "Package {$package->name} updated.");
    }

    /**
     * Delete a package. Refused while any subscription uses it — active
     * or historical — because subscriptions keep a foreign key to the
     * package and billing history must never lose its plan. Deactivate
     * the package instead when it is no longer sold.
     */
    public function destroy(Package $package): RedirectResponse
    {
        if ($package->subscriptions()->exists()) {
            return redirect()
                ->route('packages.show', $package)
                ->with('error', "Cannot delete {$package->name}: it has subscriptions attached. Deactivate it instead.");
        }

        $package->delete();

        return redirect()
            ->route('packages.index')
            ->with('success', "Package {$package->name} deleted.");
    }

    /**
     * Shared validation for create and update. Speed and price are
     * whole numbers (Mbps and IDR); deactivation is a checkbox, so an
     * unchecked box still submits a value via the hidden field.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'price_monthly' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
