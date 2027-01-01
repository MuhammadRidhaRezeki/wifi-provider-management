@extends('layouts.app')

@section('title', auth()->user()->isAdmin() ? 'Payments' : 'My payments')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ auth()->user()->isAdmin() ? 'Payments' : 'My payments' }}</h1>
    @if (auth()->user()->isAdmin())
        <div>
            <a href="{{ route('payments.export', request()->only(['search', 'status', 'method'])) }}" class="btn btn-outline-secondary">Export CSV</a>
            <a href="{{ route('payments.report') }}" class="btn btn-outline-secondary">Revenue report</a>
            <a href="{{ route('payments.create') }}" class="btn btn-primary">New bill</a>
        </div>
    @endif
</div>

<form method="GET" action="{{ route('payments.index') }}" class="row g-2 mb-3">
    @if (auth()->user()->isAdmin())
        <div class="col-md-4">
            <input type="search" name="search" class="form-control" placeholder="Search customer name or phone…" value="{{ $search }}">
        </div>
    @endif
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            @foreach (\App\Models\Payment::STATUSES as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="method" class="form-select">
            <option value="">All methods</option>
            @foreach (\App\Models\Payment::METHODS as $option)
                <option value="{{ $option }}" @selected($method === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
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
                    <th>Bill</th>
                    <th>Customer</th>
                    <th>Period</th>
                    <th>Method</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td>
                            <a href="{{ route('payments.show', $payment) }}">{{ $payment->reference ?? 'Bill #'.$payment->id }}</a>
                            <div class="text-muted small">{{ $payment->created_at->format('d M Y') }}</div>
                        </td>
                        <td>{{ $payment->customer->name }}</td>
                        <td>{{ $payment->period_start->format('d M Y') }} – {{ $payment->period_end->format('d M Y') }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                        <td class="text-end">{{ $payment->formatted_amount }}</td>
                        <td>
                            <span class="badge text-bg-{{ $payment->status === 'paid' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger') }}">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('payments.show', $payment) }}" class="btn btn-sm btn-outline-secondary">Receipt</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No payments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($payments->hasPages())
        <div class="card-footer">
            {{ $payments->links() }}
        </div>
    @endif
</div>
@endsection
