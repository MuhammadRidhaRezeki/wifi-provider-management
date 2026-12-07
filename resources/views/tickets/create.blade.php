@extends('layouts.app')

@section('title', 'Report ticket')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Report ticket</h1>
    <a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary">Back to tickets</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('tickets.store') }}">
            @csrf
            @include('tickets._form')
            <button type="submit" class="btn btn-primary">Report ticket</button>
        </form>
    </div>
</div>
@endsection
