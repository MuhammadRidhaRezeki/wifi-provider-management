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
        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $customer->name) }}" required autofocus>
    </div>
    <div class="col-md-6 mb-3">
        <label for="phone" class="form-label">Phone</label>
        <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" required>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="email" class="form-label">Email <span class="text-muted">(optional)</span></label>
        <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $customer->email) }}">
    </div>
    <div class="col-md-6 mb-3">
        <label for="id_card_number" class="form-label">ID card number <span class="text-muted">(optional)</span></label>
        <input type="text" class="form-control" id="id_card_number" name="id_card_number" value="{{ old('id_card_number', $customer->id_card_number) }}">
    </div>
</div>

<div class="mb-3">
    <label for="address" class="form-label">Address</label>
    <textarea class="form-control" id="address" name="address" rows="2" required>{{ old('address', $customer->address) }}</textarea>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="status" class="form-label">Status</label>
        <select class="form-select" id="status" name="status" required>
            @foreach (\App\Models\Customer::STATUSES as $option)
                <option value="{{ $option }}" @selected(old('status', $customer->status ?? 'active') === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label for="notes" class="form-label">Notes <span class="text-muted">(optional)</span></label>
        <input type="text" class="form-control" id="notes" name="notes" value="{{ old('notes', $customer->notes) }}">
    </div>
</div>
