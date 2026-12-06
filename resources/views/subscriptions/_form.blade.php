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
        <label for="customer_id" class="form-label">Customer</label>
        <select class="form-select" id="customer_id" name="customer_id" required autofocus>
            <option value="">— Select customer —</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected((int) old('customer_id', $subscription->customer_id) === $customer->id)>{{ $customer->name }} ({{ $customer->phone }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label for="package_id" class="form-label">Package</label>
        <select class="form-select" id="package_id" name="package_id" required>
            <option value="">— Select package —</option>
            @foreach ($packages as $package)
                <option value="{{ $package->id }}" @selected((int) old('package_id', $subscription->package_id) === $package->id)>{{ $package->name }} — {{ $package->formatted_price }}/mo</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="technician_id" class="form-label">Installing technician <span class="text-muted">(optional)</span></label>
        <select class="form-select" id="technician_id" name="technician_id">
            <option value="">— None assigned —</option>
            @foreach ($technicians as $technician)
                <option value="{{ $technician->id }}" @selected((int) old('technician_id', $subscription->technician_id) === $technician->id)>{{ $technician->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label for="status" class="form-label">Status</label>
        <select class="form-select" id="status" name="status" required>
            @foreach (\App\Models\Subscription::STATUSES as $option)
                <option value="{{ $option }}" @selected(old('status', $subscription->status ?? 'active') === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label for="installation_fee" class="form-label">Installation fee (IDR)</label>
        <input type="number" class="form-control" id="installation_fee" name="installation_fee" value="{{ old('installation_fee', $subscription->installation_fee ?? 0) }}" min="0" step="1000" required>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="start_date" class="form-label">Start date</label>
        <input type="date" class="form-control" id="start_date" name="start_date" value="{{ old('start_date', $subscription->start_date?->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label for="end_date" class="form-label">End date <span class="text-muted">(optional)</span></label>
        <input type="date" class="form-control" id="end_date" name="end_date" value="{{ old('end_date', $subscription->end_date?->format('Y-m-d')) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label for="installation_date" class="form-label">Installation date <span class="text-muted">(optional)</span></label>
        <input type="date" class="form-control" id="installation_date" name="installation_date" value="{{ old('installation_date', $subscription->installation_date?->format('Y-m-d')) }}">
    </div>
</div>

<div class="mb-3">
    <label for="notes" class="form-label">Notes <span class="text-muted">(optional)</span></label>
    <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes', $subscription->notes) }}</textarea>
</div>
