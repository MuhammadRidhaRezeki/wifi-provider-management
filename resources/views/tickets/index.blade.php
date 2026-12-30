@extends('layouts.app')

@section('title', 'Tickets')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ auth()->user()->isAdmin() ? 'Tickets' : 'My tickets' }}</h1>
    @if (auth()->user()->isAdmin())
        <a href="{{ route('tickets.create') }}" class="btn btn-primary">Report ticket</a>
    @elseif (auth()->user()->isCustomer())
        <a href="{{ route('my-tickets.create') }}" class="btn btn-primary">Report a problem</a>
    @endif
</div>

<form method="GET" action="{{ route('tickets.index') }}" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="search" name="search" class="form-control" placeholder="Search title or customer…" value="{{ $search }}">
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            @foreach (\App\Models\Ticket::STATUSES as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="category" class="form-select">
            <option value="">All categories</option>
            @foreach (\App\Models\Ticket::CATEGORIES as $option)
                <option value="{{ $option }}" @selected($category === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="priority" class="form-select">
            <option value="">All priorities</option>
            @foreach (\App\Models\Ticket::PRIORITIES as $option)
                <option value="{{ $option }}" @selected($priority === $option)>{{ ucfirst($option) }}</option>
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
                    <th>Ticket</th>
                    <th>Customer</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Technician</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    <tr>
                        <td>
                            <a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->title }}</a>
                            <div class="text-muted small">#{{ $ticket->id }} &middot; {{ $ticket->created_at->format('d M Y') }}</div>
                        </td>
                        <td>{{ $ticket->customer->name }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</td>
                        <td>
                            <span class="badge text-bg-{{ $ticket->priority === 'urgent' ? 'danger' : ($ticket->priority === 'high' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($ticket->priority) }}
                            </span>
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $ticket->status === 'open' ? 'danger' : ($ticket->status === 'in_progress' ? 'warning' : ($ticket->status === 'resolved' ? 'success' : 'secondary')) }}">
                                {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                            </span>
                        </td>
                        <td>{{ $ticket->technician?->name ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-sm btn-outline-secondary">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No tickets found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tickets->hasPages())
        <div class="card-footer">
            {{ $tickets->links() }}
        </div>
    @endif
</div>
@endsection
