@extends('layouts.app')

@section('title', 'Add subscription')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Add subscription</h1>
    <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-secondary">Back to subscriptions</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('subscriptions.store') }}">
            @csrf
            @include('subscriptions._form')
            <button type="submit" class="btn btn-primary">Create subscription</button>
        </form>
    </div>
</div>
@endsection
