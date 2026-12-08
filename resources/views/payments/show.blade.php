@extends('layouts.app')

@section('title', 'Receipt '.($payment->reference ?? 'Bill #'.$payment->id))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Receipt {{ $payment->reference ?? 'Bill #'.$payment->id }}</h1>
    <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Back to payments</a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-3">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Payment receipt</span>
                <span class="badge text-bg-{{ $payment->status === 'paid' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger') }}">
                    {{ ucfirst($payment->status) }}
                </span>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Customer</dt>
                    <dd class="col-sm-8">{{ $payment->customer->name }} ({{ $payment->customer->phone }})</dd>

                    <dt class="col-sm-4">Subscription</dt>
                    <dd class="col-sm-8"><a href="{{ route('subscriptions.show', $payment->subscription) }}">{{ $payment->subscription->package->name }}</a></dd>

                    <dt class="col-sm-4">Billing period</dt>
                    <dd class="col-sm-8">{{ $payment->period_start->format('d M Y') }} – {{ $payment->period_end->format('d M Y') }}</dd>

                    <dt class="col-sm-4">Amount</dt>
                    <dd class="col-sm-8"><strong>{{ $payment->formatted_amount }}</strong></dd>

                    <dt class="col-sm-4">Payment method</dt>
                    <dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</dd>

                    <dt class="col-sm-4">Reference</dt>
                    <dd class="col-sm-8">{{ $payment->reference ?? '— (assigned when paid)' }}</dd>

                    <dt class="col-sm-4">Paid at</dt>
                    <dd class="col-sm-8">{{ $payment->paid_at?->format('d M Y, H:i') ?? '—' }}</dd>

                    <dt class="col-sm-4">Billed on</dt>
                    <dd class="col-sm-8">{{ $payment->created_at->format('d M Y, H:i') }}</dd>
                </dl>
            </div>
        </div>
    </div>
    @if (auth()->user()->isAdmin())
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">Actions</div>
                <div class="card-body d-grid gap-2">
                    @if ($payment->status === 'pending')
                        <form method="POST" action="{{ route('payments.mark-paid', $payment) }}">
                            @csrf
                            <button type="submit" class="btn btn-success w-100">Mark as paid</button>
                        </form>
                    @else
                        <p class="text-muted mb-2">This bill is {{ $payment->status }} — it can no longer be marked as paid.</p>
                    @endif
                    <form method="POST" action="{{ route('subscriptions.payments.generate', $payment->subscription) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary w-100">Generate next bill</button>
                    </form>
                    <a href="{{ route('subscriptions.show', $payment->subscription) }}" class="btn btn-outline-secondary">View subscription</a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
