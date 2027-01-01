@extends('layouts.app')

@section('title', 'Customers')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Customers</h1>
    <div>
        <a href="{{ route('customers.export', request()->only(['search', 'status'])) }}" class="btn btn-outline-secondary">Export CSV</a>
        <a href="{{ route('customers.create') }}" class="btn btn-primary">Add customer</a>
    </div>
</div>

<form method="GET" action="{{ route('customers.index') }}" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="search" name="search" class="form-control" placeholder="Search name, phone or email…" value="{{ $search }}">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            @foreach (\App\Models\Customer::STATUSES as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Package</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td>
                            <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a>
                            @if ($customer->email)
                                <br><span class="text-muted small">{{ $customer->email }}</span>
                            @endif
                        </td>
                        <td>{{ $customer->phone }}</td>
                        <td>{{ $customer->activeSubscription?->package?->name ?? '—' }}</td>
                        <td>
                            <span class="badge text-bg-{{ $customer->status === 'active' ? 'success' : ($customer->status === 'suspended' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($customer->status) }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No customers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($customers->hasPages())
        <div class="card-footer">
            {{ $customers->links() }}
        </div>
    @endif
</div>
@endsection
