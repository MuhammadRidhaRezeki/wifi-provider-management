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
                <option value="{{ $customer->id }}" @selected((int) old('customer_id', $ticket->customer_id) === $customer->id)>{{ $customer->name }} ({{ $customer->phone }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label for="subscription_id" class="form-label">Subscription <span class="text-muted">(optional — must belong to the customer above)</span></label>
        <select class="form-select" id="subscription_id" name="subscription_id">
            <option value="">— None —</option>
            @foreach ($subscriptions as $subscription)
                <option value="{{ $subscription->id }}" @selected((int) old('subscription_id', $ticket->subscription_id) === $subscription->id)>{{ $subscription->customer->name }} — {{ $subscription->package->name }} ({{ ucfirst($subscription->status) }})</option>
            @endforeach
        </select>
    </div>
</div>

<div class="mb-3">
    <label for="title" class="form-label">Title</label>
    <input type="text" class="form-control" id="title" name="title" value="{{ old('title', $ticket->title) }}" maxlength="255" required>
</div>

<div class="mb-3">
    <label for="description" class="form-label">Description</label>
    <textarea class="form-control" id="description" name="description" rows="3" required>{{ old('description', $ticket->description) }}</textarea>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="category" class="form-label">Category</label>
        <select class="form-select" id="category" name="category" required>
            @foreach (\App\Models\Ticket::CATEGORIES as $option)
                <option value="{{ $option }}" @selected(old('category', $ticket->category ?? 'other') === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label for="priority" class="form-label">Priority</label>
        <select class="form-select" id="priority" name="priority" required>
            @foreach (\App\Models\Ticket::PRIORITIES as $option)
                <option value="{{ $option }}" @selected(old('priority', $ticket->priority ?? 'medium') === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label for="technician_id" class="form-label">Assigned technician <span class="text-muted">(optional)</span></label>
        <select class="form-select" id="technician_id" name="technician_id">
            <option value="">— None yet —</option>
            @foreach ($technicians as $technician)
                <option value="{{ $technician->id }}" @selected((int) old('technician_id', $ticket->technician_id) === $technician->id)>{{ $technician->name }}</option>
            @endforeach
        </select>
    </div>
</div>
