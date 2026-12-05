@extends('layouts.app')

@section('title', $customer->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $customer->name }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-primary">Edit</a>
        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Back to customers</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Profile</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8">{{ $customer->phone }}</dd>
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8">{{ $customer->email ?? '—' }}</dd>
                    <dt class="col-sm-4">Address</dt>
                    <dd class="col-sm-8">{{ $customer->address }}</dd>
                    <dt class="col-sm-4">ID card</dt>
                    <dd class="col-sm-8">{{ $customer->id_card_number ?? '—' }}</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">{{ ucfirst($customer->status) }}</dd>
                    <dt class="col-sm-4">Login account</dt>
                    <dd class="col-sm-8">{{ $customer->user?->email ?? 'Walk-in (no login yet)' }}</dd>
                    @if ($customer->notes)
                        <dt class="col-sm-4">Notes</dt>
                        <dd class="col-sm-8">{{ $customer->notes }}</dd>
                    @endif
                    <dt class="col-sm-4">Since</dt>
                    <dd class="col-sm-8">{{ $customer->created_at->format('d M Y') }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Active subscription</div>
            <div class="card-body">
                @if ($customer->activeSubscription)
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Package</dt>
                        <dd class="col-sm-8">{{ $customer->activeSubscription->package?->name ?? '—' }}</dd>
                        <dt class="col-sm-4">Period</dt>
                        <dd class="col-sm-8">{{ $customer->activeSubscription->start_date }} &rarr; {{ $customer->activeSubscription->end_date }}</dd>
                        <dt class="col-sm-4">Status</dt>
                        <dd class="col-sm-8">{{ ucfirst($customer->activeSubscription->status) }}</dd>
                        <dt class="col-sm-4">Install fee</dt>
                        <dd class="col-sm-8">Rp {{ number_format($customer->activeSubscription->installation_fee, 0, ',', '.') }}</dd>
                    </dl>
                @else
                    <p class="text-muted mb-0">No active subscription.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Recent payments</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr><th>Period</th><th>Amount</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>{{ $payment->period_start }} &rarr; {{ $payment->period_end }}</td>
                                <td>Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td>{{ ucfirst($payment->status) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Recent tickets</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr><th>Title</th><th>Priority</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr>
                                <td>{{ $ticket->title }}</td>
                                <td>{{ ucfirst($ticket->priority) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No tickets yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if (! $customer->activeSubscription)
    <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="mt-4"
          onsubmit="return confirm('Delete {{ $customer->name }}? This cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">Delete customer</button>
    </form>
@endif
@endsection
