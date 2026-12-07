<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TicketController;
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
    Route::resource('customers', CustomerController::class);

    // Slice 3 — Package & subscription management, expiry reminders.
    Route::resource('packages', PackageController::class);
    Route::resource('subscriptions', SubscriptionController::class)->except(['destroy']);
    Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])
        ->name('subscriptions.renew');
    Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])
        ->name('subscriptions.cancel');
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

Route::get('/my-profile', [CustomerController::class, 'profile'])
    ->name('customers.profile')
    ->middleware(['auth', 'role:customer']);
