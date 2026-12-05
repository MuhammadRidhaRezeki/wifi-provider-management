@extends('layouts.app')

@section('title', 'Add customer')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Add customer</div>
            <div class="card-body">
                <form method="POST" action="{{ route('customers.store') }}">
                    @csrf
                    @include('customers._form')
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create customer</button>
                        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </d-flex>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
