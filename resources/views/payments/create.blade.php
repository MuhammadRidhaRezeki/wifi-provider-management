@extends('layouts.app')

@section('title', 'New bill')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">New bill</h1>
    <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Back to payments</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('payments.store') }}">
            @csrf

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="subscription_id" class="form-label">Subscription</label>
                    <select class="form-select" id="subscription_id" name="subscription_id" required autofocus>
                        <option value="">— Select subscription —</option>
                        @foreach ($subscriptions as $subscription)
                            <option value="{{ $subscription->id }}" @selected((int) old('subscription_id', $selected?->id) === $subscription->id)>{{ $subscription->customer->name }} — {{ $subscription->package->name }} ({{ $subscription->package->formatted_price }}/mo)</option>
                        @endforeach
                    </select>
                    <div class="form-text">Amount and period default to this subscription's next unbilled month; adjust them below if needed.</div>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="amount" class="form-label">Amount (IDR)</label>
                    <input type="number" class="form-control" id="amount" name="amount" value="{{ old('amount', $payment->amount) }}" min="0" step="1000" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="payment_method" class="form-label">Payment method</label>
                    <select class="form-select" id="payment_method" name="payment_method" required>
                        @foreach (\App\Models\Payment::METHODS as $option)
                            <option value="{{ $option }}" @selected(old('payment_method', $payment->payment_method) === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="period_start" class="form-label">Period start</label>
                    <input type="date" class="form-control" id="period_start" name="period_start" value="{{ old('period_start', $payment->period_start?->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="period_end" class="form-label">Period end</label>
                    <input type="date" class="form-control" id="period_end" name="period_end" value="{{ old('period_end', $payment->period_end?->format('Y-m-d')) }}" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Create bill</button>
        </form>
    </div>
</div>
@endsection
