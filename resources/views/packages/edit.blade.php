@extends('layouts.app')

@section('title', 'Edit '.$package->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Edit {{ $package->name }}</h1>
    <a href="{{ route('packages.show', $package) }}" class="btn btn-outline-secondary">Back to package</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('packages.update', $package) }}">
            @csrf
            @method('PUT')
            @include('packages._form')
            <button type="submit" class="btn btn-primary">Save changes</button>
        </form>
    </div>
</div>
@endsection
