@extends('layouts.app')

@section('title', 'Packages')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Packages</h1>
    <a href="{{ route('packages.create') }}" class="btn btn-primary">Add package</a>
</div>

<form method="GET" action="{{ route('packages.index') }}" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="search" name="search" class="form-control" placeholder="Search name or description…" value="{{ $search }}">
    </div>
    <div class="col-md-3">
        <select name="active" class="form-select">
            <option value="">All packages</option>
            <option value="1" @selected($active === '1')>Active only</option>
            <option value="0" @selected($active === '0')>Inactive only</option>
        </select>
    </div>
    <div class="col-md-3">
        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Speed</th>
                    <th>Monthly price</th>
                    <th>Active subs</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($packages as $package)
                    <tr>
                        <td>
                            <a href="{{ route('packages.show', $package) }}">{{ $package->name }}</a>
                            @if ($package->description)
                                <br><span class="text-muted small">{{ $package->description }}</span>
                            @endif
                        </td>
                        <td>{{ $package->speed_mbps }} Mbps</td>
                        <td>{{ $package->formatted_price }}</td>
                        <td>{{ $package->active_subscriptions_count }}</td>
                        <td>
                            <span class="badge text-bg-{{ $package->is_active ? 'success' : 'secondary' }}">
                                {{ $package->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('packages.edit', $package) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No packages found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($packages->hasPages())
        <div class="card-footer">
            {{ $packages->links() }}
        </div>
    @endif
</div>
@endsection
