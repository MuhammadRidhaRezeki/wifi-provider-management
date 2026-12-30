@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<h1 class="h3 mb-3">My Profile</h1>

@if ($customer === null)
    <div class="alert alert-info">
        No customer profile is linked to your login yet. Ask an admin to
        link your account, or register as a walk-in customer at the office.
    </div>
@else
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">My details</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Name</dt>
                        <dd class="col-sm-8">{{ $customer->name }}</dd>
                        <dt class="col-sm-4">Phone</dt>
                        <dd class="col-sm-8">{{ $customer->phone }}</dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $customer->email ?? '—' }}</dd>
                        <dt class="col-sm-4">Address</dt>
                        <dd class="col-sm-8">{{ $customer->address }}</dd>
                        <dt class="col-sm-4">Status</dt>
                        <dd class="col-sm-8">{{ ucfirst($customer->status) }}</dd>
                        <dt class="col-sm-4">Customer since</dt>
                        <dd class="col-sm-8">{{ $customer->created_at->format('d M Y') }}</dd>
                    </dl>
                    <p class="text-muted small mt-3 mb-0">Spotted a mistake? Contact the admin to update your details.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">My subscription</div>
                <div class="card-body">
                    @if ($subscription)
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Package</dt>
                            <dd class="col-sm-8">{{ $subscription->package?->name ?? '—' }}</dd>
                            <dt class="col-sm-4">Period</dt>
                            <dd class="col-sm-8">{{ $subscription->start_date }} &rarr; {{ $subscription->end_date }}</dd>
                            <dt class="col-sm-4">Status</dt>
                            <dd class="col-sm-8">{{ ucfirst($subscription->status) }}</dd>
                        </dl>
                    @else
                        <p class="text-muted mb-0">You have no active subscription.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">My payments</div>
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
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>My tickets</span>
                    <a href="{{ route('my-tickets.create') }}" class="btn btn-sm btn-primary">Report a problem</a>
                </div>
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
@endif
@endsection
