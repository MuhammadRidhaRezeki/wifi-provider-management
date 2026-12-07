@extends('layouts.app')

@section('title', 'Edit ticket #'.$ticket->id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Edit ticket #{{ $ticket->id }}</h1>
    <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-outline-secondary">Back to ticket</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('tickets.update', $ticket) }}">
            @csrf
            @method('PUT')
            @include('tickets._form')
            <p class="text-muted small">The status is not edited here — move it through the workflow buttons on the ticket page (start / resolve / close / reopen).</p>
            <button type="submit" class="btn btn-primary">Save changes</button>
        </form>
    </div>
</div>
@endsection
