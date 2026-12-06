@extends('layouts.app')

@section('title', $package->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $package->name }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('packages.edit', $package) }}" class="btn btn-primary">Edit</a>
        <a href="{{ route('packages.index') }}" class="btn btn-outline-secondary">Back to packages</a>
    </div>
</div>

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Plan</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Speed</dt>
                    <dd class="col-sm-8">{{ $package->speed_mbps }} Mbps</dd>
                    <dt class="col-sm-4">Monthly price</dt>
                    <dd class="col-sm-8">{{ $package->formatted_price }}</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">{{ $package->is_active ? 'Active' : 'Inactive' }}</dd>
                    @if ($package->description)
                        <dt class="col-sm-4">Description</dt>
                        <dd class="col-sm-8">{{ $package->description }}</dd>
                    @endif
                    <dt class="col-sm-4">Active subscriptions</dt>
                    <dd class="col-sm-8">{{ $package->active_subscriptions_count }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Danger zone</div>
            <div class="card-body">
                <p class="text-muted">A package with subscriptions attached cannot be deleted — deactivate it instead, so billing history keeps its plan.</p>
                <form method="POST" action="{{ route('packages.destroy', $package) }}" onsubmit="return confirm('Delete {{ $package->name }}? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">Delete package</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Subscriptions on this package</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Ends</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscriptions as $subscription)
                    <tr>
                        <td><a href="{{ route('customers.show', $subscription->customer) }}">{{ $subscription->customer->name }}</a></td>
                        <td>
                            <span class="badge text-bg-{{ $subscription->status === 'active' ? 'success' : ($subscription->status === 'expired' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($subscription->status) }}
                            </span>
                        </td>
                        <td>{{ $subscription->end_date?->format('d M Y') ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('subscriptions.show', $subscription) }}" class="btn btn-sm btn-outline-secondary">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">No subscriptions on this package yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
