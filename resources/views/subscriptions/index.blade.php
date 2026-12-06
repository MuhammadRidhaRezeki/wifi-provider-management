@extends('layouts.app')

@section('title', 'Subscriptions')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Subscriptions</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('subscriptions.index', ['expiring' => 1]) }}" class="btn btn-outline-warning">Expiring soon</a>
        <a href="{{ route('subscriptions.create') }}" class="btn btn-primary">Add subscription</a>
    </div>
</div>

<form method="GET" action="{{ route('subscriptions.index') }}" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" name="search" class="form-control" placeholder="Search customer name or phone…" value="{{ $search }}">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            @foreach (\App\Models\Subscription::STATUSES as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <div class="form-check mt-2">
            <input type="checkbox" class="form-check-input" id="expiring" name="expiring" value="1" @checked($expiring)>
            <label class="form-check-label" for="expiring">Expiring soon</label>
        </div>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Package</th>
                    <th>Status</th>
                    <th>Ends</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscriptions as $subscription)
                    <tr>
                        <td>
                            <a href="{{ route('customers.show', $subscription->customer) }}">{{ $subscription->customer->name }}</a>
                        </td>
                        <td>{{ $subscription->package->name }}</td>
                        <td>
                            <span class="badge text-bg-{{ $subscription->status === 'active' ? 'success' : ($subscription->status === 'expired' ? 'warning' : ($subscription->status === 'paused' ? 'info' : 'secondary')) }}">
                                {{ ucfirst($subscription->status) }}
                            </span>
                            @if ($subscription->isOverdue())
                                <span class="badge text-bg-danger">Overdue</span>
                            @endif
                        </td>
                        <td>{{ $subscription->end_date?->format('d M Y') ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('subscriptions.show', $subscription) }}" class="btn btn-sm btn-outline-secondary">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No subscriptions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($subscriptions->hasPages())
        <div class="card-footer">
            {{ $subscriptions->links() }}
        </div>
    @endif
</div>
@endsection
