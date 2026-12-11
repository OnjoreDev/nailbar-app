<?php

use App\Http\Controllers\BookingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

// 1. Breeze Auth Routes
require __DIR__ . '/auth.php';

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Role-based redirect after login
    Route::get('/dashboard', function () {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user && $user->hasRole('merchant')) {
            return redirect()->route('merchant.dashboard');
        }

        if ($user && $user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        abort(403, 'No dashboard assigned to your account.');
    })->name('dashboard');
});

// 2. General Admin Dashboard & User Management (Admin Role Only)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'adminDashboard'])->name('dashboard');
    Route::get('/users', [DashboardController::class, 'users'])->name('users');
    Route::get('/reports', [DashboardController::class, 'adminReports'])->name('reports');
    Route::get('/reports/export', [DashboardController::class, 'exportCsv'])->name('reports.export');
});

// 3. Merchant Bookings, Services & Own Analytics (Merchant Role Only)
Route::middleware(['auth', 'role:merchant'])->prefix('merchant')->name('merchant.')->group(function () {
    Route::get('/dashboard', [BookingsController::class, 'merchantDashboard'])->name('dashboard');
    Route::get('/analytics', [DashboardController::class, 'merchantAnalytics'])->name('analytics');
    Route::get('/reports', [DashboardController::class, 'merchantReports'])->name('reports');
    Route::get('/reports/export', [DashboardController::class, 'exportCsv'])->name('reports.export');
    Route::resource('services', ServiceController::class);
    Route::get('/bookings/{booking}', [BookingsController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/status', [BookingsController::class, 'updateStatus'])
        ->name('bookings.update-status');
});

// 4. Booking & Payment Flow
Route::get('/booking/payment', [PaymentController::class, 'showPayment'])->name('booking.payment');
Route::post('/booking/initiate-stk', [PaymentController::class, 'initiateStkPayment'])->name('booking.initiate-stk');
Route::post('/booking/cash-checkout', [PaymentController::class, 'cashCheckout'])->name('booking.cash-checkout');
Route::get('/booking/success/{booking}', [BookingsController::class, 'success'])->name('booking.success');
Route::get('/booking/status/{booking}', [PaymentController::class, 'checkStatus'])->name('booking.status');
Route::get('/booking/waiting/{booking}', function (Booking $booking) {
    return view('bookings.waiting', compact('booking'));
})->name('booking.waiting');
Route::get('/{merchant:slug}/fully-booked', [BookingsController::class, 'fullyBooked'])->name('booking.fully-booked');

// 5. Tenant Public Booking Flow (Always at the bottom)
Route::get('/{merchant:slug}', [BookingsController::class, 'create'])->name('tenant.booking.create');
Route::post('/{merchant:slug}/check-availability', [BookingsController::class, 'checkAvailability'])->name('tenant.booking.check-availability');
