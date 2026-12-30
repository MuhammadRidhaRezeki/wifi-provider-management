@extends('layouts.app')

@section('title', 'Ticket #'.$ticket->id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Ticket #{{ $ticket->id }}</h1>
    <div class="d-flex gap-2">
        @if (auth()->user()->isAdmin())
            <a href="{{ route('tickets.edit', $ticket) }}" class="btn btn-primary">Edit</a>
        @endif
        <a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary">Back to tickets</a>
    </div>
</div>

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>{{ $ticket->title }}</span>
                <span class="badge text-bg-{{ $ticket->status === 'open' ? 'danger' : ($ticket->status === 'in_progress' ? 'warning' : ($ticket->status === 'resolved' ? 'success' : 'secondary')) }}">
                    {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                </span>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Customer</dt>
                    <dd class="col-sm-8">
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('customers.show', $ticket->customer) }}">{{ $ticket->customer->name }}</a>
                        @else
                            {{ $ticket->customer->name }}
                        @endif
                    </dd>
                    <dt class="col-sm-4">Subscription</dt>
                    <dd class="col-sm-8">
                        @if ($ticket->subscription)
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('subscriptions.show', $ticket->subscription) }}">#{{ $ticket->subscription->id }} — {{ $ticket->subscription->package->name }}</a>
                            @else
                                #{{ $ticket->subscription->id }} — {{ $ticket->subscription->package->name }}
                            @endif
                        @else
                            —
                        @endif
                    </dd>
                    <dt class="col-sm-4">Category</dt>
                    <dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</dd>
                    <dt class="col-sm-4">Priority</dt>
                    <dd class="col-sm-8">
                        <span class="badge text-bg-{{ $ticket->priority === 'urgent' ? 'danger' : ($ticket->priority === 'high' ? 'warning' : 'secondary') }}">
                            {{ ucfirst($ticket->priority) }}
                        </span>
                    </dd>
                    <dt class="col-sm-4">Technician</dt>
                    <dd class="col-sm-8">{{ $ticket->technician?->name ?? 'Not assigned yet' }}</dd>
                    <dt class="col-sm-4">Reported</dt>
                    <dd class="col-sm-8">{{ $ticket->created_at->format('d M Y H:i') }}</dd>
                    @if ($ticket->resolved_at)
                        <dt class="col-sm-4">Resolved</dt>
                        <dd class="col-sm-8">{{ $ticket->resolved_at->format('d M Y H:i') }}</dd>
                    @endif
                </dl>
                <hr>
                <p class="mb-0">{{ $ticket->description }}</p>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card">
            <div class="card-header">Workflow</div>
            <div class="card-body d-grid gap-2">
                @if (auth()->user()->isAdmin() && $ticket->isOpen())
                    <form method="POST" action="{{ route('tickets.assign', $ticket) }}">
                        @csrf
                        <div class="input-group">
                            <select class="form-select" name="technician_id" required>
                                <option value="">— Assign technician —</option>
                                @foreach ($technicians as $technician)
                                    <option value="{{ $technician->id }}" @selected($ticket->technician_id === $technician->id)>{{ $technician->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-outline-primary">Assign</button>
                        </div>
                    </form>
                @endif

                @if ((auth()->user()->isAdmin() || (auth()->user()->isTechnician() && $ticket->technician_id === auth()->id())) && $ticket->status === 'open')
                    <form method="POST" action="{{ route('tickets.start', $ticket) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Start work</button>
                    </form>
                @endif

                @if ((auth()->user()->isAdmin() || (auth()->user()->isTechnician() && $ticket->technician_id === auth()->id())) && $ticket->isOpen())
                    <form method="POST" action="{{ route('tickets.resolve', $ticket) }}" onsubmit="return confirm('Mark this ticket resolved?')">
                        @csrf
                        <button type="submit" class="btn btn-success">Resolve</button>
                    </form>
                @endif

                @if (auth()->user()->isAdmin() && $ticket->status === 'resolved')
                    <form method="POST" action="{{ route('tickets.close', $ticket) }}" onsubmit="return confirm('Close this ticket? Reopen it later if the problem comes back.')">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Close ticket</button>
                    </form>
                @endif

                @if (auth()->user()->isAdmin() && in_array($ticket->status, ['resolved', 'closed'], true))
                    <form method="POST" action="{{ route('tickets.reopen', $ticket) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-warning">Reopen ticket</button>
                    </form>
                @endif

                @if (auth()->user()->isCustomer() && in_array($ticket->status, ['resolved', 'closed'], true))
                    <form method="POST" action="{{ route('my-tickets.reopen', $ticket) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-warning">Problem is back — reopen</button>
                    </form>
                    <p class="text-muted mb-0">Reopening puts this ticket back in the office queue instead of starting a new one.</p>
                @elseif (! auth()->user()->isAdmin() && ! (auth()->user()->isTechnician() && $ticket->technician_id === auth()->id()))
                    <p class="text-muted mb-0">You can follow this ticket here. Only the admin or the assigned technician can move it through the workflow.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
