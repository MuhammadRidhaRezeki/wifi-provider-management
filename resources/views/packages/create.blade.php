@extends('layouts.app')

@section('title', 'Add package')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Add package</h1>
    <a href="{{ route('packages.index') }}" class="btn btn-outline-secondary">Back to packages</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('packages.store') }}">
            @csrf
            @include('packages._form')
            <button type="submit" class="btn btn-primary">Create package</button>
        </form>
    </div>
</div>
@endsection
