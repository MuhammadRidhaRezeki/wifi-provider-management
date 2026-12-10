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
        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required autofocus>
    </div>
    <div class="col-md-6 mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user->email) }}" required>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="phone" class="form-label">Phone <span class="text-muted">(optional)</span></label>
        <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
    </div>
    <div class="col-md-6 mb-3">
        <label for="role" class="form-label">Role</label>
        <select class="form-select" id="role" name="role" required>
            @foreach (\App\Models\User::ROLES as $option)
                <option value="{{ $option }}" @selected(old('role', $user->role ?? 'technician') === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="password" class="form-label">Password @if ($user->exists) <span class="text-muted">(leave blank to keep the current one)</span> @endif</label>
        <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" @if (! $user->exists) required @endif>
    </div>
    <div class="col-md-6 mb-3">
        <label for="password_confirmation" class="form-label">Confirm password</label>
        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" @if (! $user->exists) required @endif>
    </div>
</div>
