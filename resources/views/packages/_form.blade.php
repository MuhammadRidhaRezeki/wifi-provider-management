@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="name" class="form-label">Name</label>
        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $package->name) }}" required autofocus>
    </div>
    <div class="col-md-3 mb-3">
        <label for="speed_mbps" class="form-label">Speed (Mbps)</label>
        <input type="number" class="form-control" id="speed_mbps" name="speed_mbps" value="{{ old('speed_mbps', $package->speed_mbps) }}" min="1" max="10000" required>
    </div>
    <div class="col-md-3 mb-3">
        <label for="price_monthly" class="form-label">Monthly price (IDR)</label>
        <input type="number" class="form-control" id="price_monthly" name="price_monthly" value="{{ old('price_monthly', $package->price_monthly) }}" min="0" step="1000" required>
    </div>
</div>

<div class="mb-3">
    <label for="description" class="form-label">Description <span class="text-muted">(optional)</span></label>
    <textarea class="form-control" id="description" name="description" rows="2">{{ old('description', $package->description) }}</textarea>
</div>

<div class="mb-3 form-check">
    {{-- Hidden field so an unchecked box still submits a value. --}}
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $package->is_active ?? true))>
    <label class="form-check-label" for="is_active">Active — available for new subscriptions</label>
</div>
