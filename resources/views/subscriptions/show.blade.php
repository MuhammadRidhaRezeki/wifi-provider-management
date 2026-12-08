@extends('layouts.app')

@section('title', 'Subscription #'.$subscription->id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Subscription #{{ $subscription->id }}</h1>
    <div class="d-flex gap-2">
        @if ($subscription->status !== 'cancelled')
            <form method="POST" action="{{ route('subscriptions.renew', $subscription) }}" onsubmit="return confirm('Renew this subscription for one more month?')">
                @csrf
                <button type="submit" class="btn btn-success">Renew 1 month</button>
            </form>
            <form method="POST" action="{{ route('subscriptions.cancel', $subscription) }}" onsubmit="return confirm('Cancel this subscription? Billing and ticket history stay on record.')">
                @csrf
                <button type="submit" class="btn btn-outline-danger">Cancel</button>
            </form>
        @endif
        <a href="{{ route('subscriptions.edit', $subscription) }}" class="btn btn-primary">Edit</a>
        <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-secondary">Back to subscriptions</a>
    </div>
</div>

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Details</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Customer</dt>
                    <dd class="col-sm-8"><a href="{{ route('customers.show', $subscription->customer) }}">{{ $subscription->customer->name }}</a></dd>
                    <dt class="col-sm-4">Package</dt>
                    <dd class="col-sm-8"><a href="{{ route('packages.show', $subscription->package) }}">{{ $subscription->package->name }}</a> ({{ $subscription->package->formatted_price }}/mo)</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge text-bg-{{ $subscription->status === 'active' ? 'success' : ($subscription->status === 'expired' ? 'warning' : ($subscription->status === 'paused' ? 'info' : 'secondary')) }}">
                            {{ ucfirst($subscription->status) }}
                        </span>
                        @if ($subscription->isOverdue())
                            <span class="badge text-bg-danger">Overdue</span>
                        @endif
                    </dd>
                    <dt class="col-sm-4">Period</dt>
                    <dd class="col-sm-8">{{ $subscription->start_date->format('d M Y') }} — {{ $subscription->end_date?->format('d M Y') ?? 'open-ended' }}</dd>
                    <dt class="col-sm-4">Technician</dt>
                    <dd class="col-sm-8">{{ $subscription->technician?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Installation fee</dt>
                    <dd class="col-sm-8">Rp {{ number_format($subscription->installation_fee, 0, ',', '.') }}</dd>
                    @if ($subscription->installation_date)
                        <dt class="col-sm-4">Installed</dt>
                        <dd class="col-sm-8">{{ $subscription->installation_date->format('d M Y') }}</dd>
                    @endif
                    @if ($subscription->notes)
                        <dt class="col-sm-4">Notes</dt>
                        <dd class="col-sm-8">{{ $subscription->notes }}</dd>
                    @endif
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent payments</span>
                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('subscriptions.payments.generate', $subscription) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary">Generate next bill</button>
                    </form>
                @endif
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($payments as $payment)
                    <li class="list-group-item d-flex justify-content-between">
                        <span><a href="{{ route('payments.show', $payment) }}">Rp {{ number_format($payment->amount, 0, ',', '.') }}</a> — {{ $payment->payment_method }}</span>
                        <span class="badge text-bg-{{ $payment->status === 'paid' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger') }}">{{ $payment->status }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No payments yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Recent tickets</div>
    <ul class="list-group list-group-flush">
        @forelse ($tickets as $ticket)
            <li class="list-group-item d-flex justify-content-between">
                <span><a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->title }}</a></span>
                <span class="badge text-bg-{{ $ticket->status === 'open' ? 'danger' : ($ticket->status === 'in_progress' ? 'warning' : 'success') }}">{{ $ticket->status }}</span>
            </li>
        @empty
            <li class="list-group-item text-muted">No tickets yet.</li>
        @endforelse
    </ul>
</div>
@endsection
