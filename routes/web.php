<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard')
    ->middleware('auth');

// Slice 2 — Customer CRUD (admin) + customer profile page.
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Slice 10 — CSV export. Registered before the resource so
    // `customers/export` is not swallowed by `customers/{customer}`.
    Route::get('customers/export', [CustomerController::class, 'export'])
        ->name('customers.export');
    Route::resource('customers', CustomerController::class);

    // Slice 7 — Admin user management: staff accounts, role changes,
    // activation, and delete guards.
    Route::resource('users', UserController::class);
    Route::post('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
        ->name('users.toggle-active');

    // Slice 3 — Package & subscription management, expiry reminders.
    Route::resource('packages', PackageController::class);
    Route::resource('subscriptions', SubscriptionController::class)->except(['destroy']);
    Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])
        ->name('subscriptions.renew');
    Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])
        ->name('subscriptions.cancel');
});

// Slice 5 — Payments: billing generation, receipts, revenue report.
// The report route MUST be registered before the shared index/show
// resource below: otherwise `payments/report` matches
// `payments/{payment}` (the show route) first and returns 404.
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('payments/report', [PaymentController::class, 'report'])
        ->name('payments.report');
    // Slice 10 — CSV export, before the shared index/show resource
    // below for the same reason as the report route.
    Route::get('payments/export', [PaymentController::class, 'export'])
        ->name('payments.export');
    Route::resource('payments', PaymentController::class)->only(['create', 'store']);
    Route::post('payments/{payment}/mark-paid', [PaymentController::class, 'markPaid'])
        ->name('payments.mark-paid');
    Route::post('subscriptions/{subscription}/payments/generate', [PaymentController::class, 'generate'])
        ->name('subscriptions.payments.generate');
});

// Slice 4 — Ticket workflow (create, assign, resolve, close).
// Everyone signed in can list and view tickets, but the list and the
// detail page are scoped by role inside the controller (admin: all,
// technician: assigned, customer: own). Workflow actions enforce
// their own role rules there too.
//
// The admin routes MUST be registered before the shared index/show
// routes: otherwise `tickets/create` matches `tickets/{ticket}` (the
// show route) first and returns 404.
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('tickets', TicketController::class)->except(['index', 'show', 'destroy']);
    Route::post('tickets/{ticket}/assign', [TicketController::class, 'assign'])
        ->name('tickets.assign');
    Route::post('tickets/{ticket}/close', [TicketController::class, 'close'])
        ->name('tickets.close');
    Route::post('tickets/{ticket}/reopen', [TicketController::class, 'reopen'])
        ->name('tickets.reopen');
});

Route::middleware('auth')->group(function () {
    Route::resource('tickets', TicketController::class)->only(['index', 'show']);
    Route::post('tickets/{ticket}/start', [TicketController::class, 'start'])
        ->name('tickets.start');
    Route::post('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])
        ->name('tickets.resolve');
});

// Slice 9 — Customer self-service tickets: report a problem and
// reopen an own ticket that came back. The customer is resolved
// from the login inside the controller, never from the request.
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('my-tickets/create', [TicketController::class, 'createOwn'])
        ->name('my-tickets.create');
    Route::post('my-tickets', [TicketController::class, 'storeOwn'])
        ->name('my-tickets.store');
    Route::post('my-tickets/{ticket}/reopen', [TicketController::class, 'reopenOwn'])
        ->name('my-tickets.reopen');
});

// Slice 5 — Payments list and receipts, role-scoped inside the
// controller (admin: all, customer: own). Technicians have no bills,
// so the role middleware keeps them out entirely.
Route::middleware(['auth', 'role:admin,customer'])->group(function () {
    Route::resource('payments', PaymentController::class)->only(['index', 'show']);
});

Route::get('/my-profile', [CustomerController::class, 'profile'])
    ->name('customers.profile')
    ->middleware(['auth', 'role:customer']);
