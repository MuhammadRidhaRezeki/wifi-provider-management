@extends('layouts.app')

@section('title', 'Edit subscription')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Edit subscription</h1>
    <a href="{{ route('subscriptions.show', $subscription) }}" class="btn btn-outline-secondary">Back to subscription</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('subscriptions.update', $subscription) }}">
            @csrf
            @method('PUT')
            @include('subscriptions._form')
            <button type="submit" class="btn btn-primary">Save changes</button>
        </form>
    </div>
</div>
@endsection
