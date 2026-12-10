@extends('layouts.app')

@section('title', 'Add user')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Add user</div>
            <div class="card-body">
                <p class="text-muted">Create a staff account (technician or admin). Customer accounts are created by self-registration.</p>
                <form method="POST" action="{{ route('users.store') }}">
                    @csrf
                    @include('users._form')
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create user</button>
                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
