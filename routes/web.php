<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\SubscriptionController;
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

Route::get('/my-profile', [CustomerController::class, 'profile'])
    ->name('customers.profile')
    ->middleware(['auth', 'role:customer']);
