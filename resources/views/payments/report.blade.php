@extends('layouts.app')

@section('title', 'Revenue report')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Revenue report</h1>
    <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Back to payments</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card text-bg-success">
            <div class="card-body">
                <h2 class="card-title h4">Rp {{ number_format($revenue_this_month, 0, ',', '.') }}</h2>
                <p class="card-text mb-0">Revenue this month ({{ now()->format('F Y') }})</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-bg-warning">
            <div class="card-body">
                <h2 class="card-title h4">Rp {{ number_format($pending_total, 0, ',', '.') }}</h2>
                <p class="card-text mb-0">Outstanding — {{ $pending_count }} unpaid {{ $pending_count === 1 ? 'bill' : 'bills' }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-bg-danger">
            <div class="card-body">
                <h2 class="card-title h4">{{ $failed_count }}</h2>
                <p class="card-text mb-0">Failed payments</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Paid revenue by month</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th class="text-end">Paid total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($monthly as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-end">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">Paid revenue by method</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Method</th>
                            <th class="text-end">Bills</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($by_method as $row)
                            <tr>
                                <td>{{ ucfirst(str_replace('_', ' ', $row->payment_method)) }}</td>
                                <td class="text-end">{{ $row->count }}</td>
                                <td class="text-end">Rp {{ number_format($row->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No paid bills yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
