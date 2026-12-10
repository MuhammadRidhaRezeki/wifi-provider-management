@extends('layouts.app')

@section('title', $user->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $user->name }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('users.edit', $user) }}" class="btn btn-primary">Edit</a>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Back to users</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Account</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8">{{ $user->email }}</dd>
                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                    <dt class="col-sm-4">Role</dt>
                    <dd class="col-sm-8">{{ ucfirst($user->role) }}</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">{{ $user->is_active ? 'Active' : 'Inactive (cannot sign in)' }}</dd>
                    <dt class="col-sm-4">Open tickets</dt>
                    <dd class="col-sm-8">{{ $openTickets }}</dd>
                    <dt class="col-sm-4">Active installs</dt>
                    <dd class="col-sm-8">{{ $activeInstalls }}</dd>
                    <dt class="col-sm-4">Since</dt>
                    <dd class="col-sm-8">{{ $user->created_at->format('d M Y') }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Linked customer profile</div>
            <div class="card-body">
                @forelse ($user->customers as $customer)
                    <p class="mb-1">
                        <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a>
                        <span class="text-muted">— {{ $customer->activeSubscription?->package?->name ?? 'no active subscription' }}</span>
                    </p>
                @empty
                    <p class="text-muted mb-0">No customer profile linked to this login.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Assigned tickets</div>
    <div class="card-body">
        @forelse ($user->assignedTickets as $ticket)
            <p class="mb-1">
                <a href="{{ route('tickets.show', $ticket) }}">#{{ $ticket->id }} — {{ $ticket->title }}</a>
                <span class="text-muted">({{ $ticket->customer?->name ?? '—' }}, {{ $ticket->status }})</span>
            </p>
        @empty
            <p class="text-muted mb-0">No tickets assigned.</p>
        @endforelse
    </div>
</div>

<div class="d-flex gap-2">
    <form method="POST" action="{{ route('users.toggle-active', $user) }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-outline-warning">
            {{ $user->is_active ? 'Deactivate account' : 'Activate account' }}
        </button>
    </form>
    <form method="POST" action="{{ route('users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Delete this user? This cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">Delete user</button>
    </form>
</div>
@endsection
