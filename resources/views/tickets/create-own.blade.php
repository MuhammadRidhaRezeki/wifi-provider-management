@extends('layouts.app')

@section('title', 'Report a problem')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Report a problem</h1>
    <a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary">Back to my tickets</a>
</div>

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if ($openCount >= $maxOpen)
    <div class="alert alert-warning">
        You already have {{ $openCount }} open tickets (the most you can keep open at once).
        Please wait for one to be resolved, or call the office if this is urgent.
    </div>
@elseif ($openCount > 0)
    <p class="text-muted">You have {{ $openCount }} open {{ $openCount === 1 ? 'ticket' : 'tickets' }} right now; you can keep up to {{ $maxOpen }} open at once.</p>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('my-tickets.store') }}">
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

            <div class="mb-3">
                <label for="subscription_id" class="form-label">Subscription <span class="text-muted">(optional — which connection is this about?)</span></label>
                <select class="form-select" id="subscription_id" name="subscription_id">
                    <option value="">— Not sure / general —</option>
                    @foreach ($subscriptions as $subscription)
                        <option value="{{ $subscription->id }}" @selected((int) old('subscription_id') === $subscription->id)>
                            #{{ $subscription->id }} — {{ $subscription->package->name }} (until {{ $subscription->end_date->format('d M Y') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input type="text" class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" placeholder="e.g. Internet mati sejak pagi" required autofocus>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">What happened?</label>
                <textarea class="form-control" id="description" name="description" rows="4" placeholder="Since when, what the modem lights show, anything you already tried…" required>{{ old('description') }}</textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category" required>
                        @foreach (\App\Models\Ticket::CATEGORIES as $option)
                            <option value="{{ $option }}" @selected(old('category', 'other') === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="priority" class="form-label">How bad is it?</label>
                    <select class="form-select" id="priority" name="priority" required>
                        @foreach (['low', 'medium', 'high'] as $option)
                            <option value="{{ $option }}" @selected(old('priority', 'medium') === $option)>{{ ucfirst($option) }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">The office can raise this to urgent after triage.</div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" @disabled($openCount >= $maxOpen)>Send report</button>
        </form>
    </div>
</div>
@endsection
