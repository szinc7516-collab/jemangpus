<?php

use App\Http\Controllers\AIRecommendationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [BookingController::class, 'dashboard'])
    ->middleware(['auth', 'verified', 'prevent-back-history'])
    ->name('dashboard');

Route::middleware(['auth', 'prevent-back-history'])->group(function () {
    Route::get('/peminjaman', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/riwayat-peminjaman', [BookingController::class, 'history'])->name('bookings.history');
    Route::get('/booking', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}/ticket', [BookingController::class, 'ticket'])->name('bookings.ticket');
    Route::patch('/bookings/{booking}/verify', [BookingController::class, 'verify'])->name('bookings.verify');
    Route::patch('/bookings/{booking}/force-cancel', [BookingController::class, 'forceCancel'])->name('bookings.forceCancel');
    Route::patch('/bookings/{booking}/revision', [BookingController::class, 'submitRevision'])->name('bookings.submitRevision');
    Route::post('/ai/recommend-room', [AIRecommendationController::class, 'recommend'])
        ->middleware('throttle:10,1')
        ->name('ai.recommendRoom');
    Route::get('/notifications', [BookingController::class, 'notifications'])->name('notifications.index');
    Route::patch('/notifications/read-all', [BookingController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
    Route::patch('/notifications/{notification}/read', [BookingController::class, 'markNotificationRead'])->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';