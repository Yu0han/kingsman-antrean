<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\QueueController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\EnsureOwner;
use Illuminate\Support\Facades\Route;

// ---------- Pelanggan ----------
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/status.json', [PublicController::class, 'status'])->name('status');
Route::get('/cabang/{branch}', [PublicController::class, 'form'])->name('branch.form');
Route::get('/cabang/{branch}/slot', [PublicController::class, 'slots'])->name('branch.slots');
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/cabang/{branch}/antre', [PublicController::class, 'storeQueue'])->name('queue.store');
    Route::post('/cabang/{branch}/booking', [PublicController::class, 'storeBooking'])->name('booking.store');
});

Route::get('/tiket/{ticket}', [PublicController::class, 'ticket'])->name('ticket.show');
Route::get('/tiket/{ticket}/status', [PublicController::class, 'ticketStatus'])->name('ticket.status');
Route::post('/tiket/{ticket}/batal', [PublicController::class, 'cancel'])->name('ticket.cancel');
Route::get('/tiket/{ticket}/ganti-jadwal', [PublicController::class, 'rescheduleForm'])->name('ticket.reschedule');
Route::post('/tiket/{ticket}/ganti-jadwal', [PublicController::class, 'reschedule']);

Route::get('/bayar/{ticket}', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/bayar/{ticket}', [PaymentController::class, 'start'])->name('payment.start');
Route::get('/bayar/{ticket}/transfer', [PaymentController::class, 'manual'])->name('payment.manual');
Route::post('/bayar/{ticket}/transfer', [PaymentController::class, 'uploadProof'])->middleware('throttle:5,1')->name('payment.proof');
Route::post('/webhook/midtrans', [PaymentController::class, 'midtransWebhook'])->name('webhook.midtrans');

// ---------- Admin / Kasir ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'form'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [QueueController::class, 'index'])->name('dashboard');
        Route::get('/live', [QueueController::class, 'live'])->name('live');
        Route::post('/walkin', [QueueController::class, 'walkin'])->name('walkin');
        Route::post('/tiket/{ticket}/{action}', [QueueController::class, 'action'])->name('ticket.action');
        Route::get('/tiket/{ticket}/bukti', [QueueController::class, 'proof'])->name('ticket.proof');
        Route::get('/riwayat', [QueueController::class, 'history'])->name('history');
        Route::get('/booking', [QueueController::class, 'bookings'])->name('bookings');

        Route::middleware(EnsureOwner::class)->group(function () {
            Route::get('/layanan', [SettingsController::class, 'services'])->name('services');
            Route::post('/layanan/{service?}', [SettingsController::class, 'saveService'])->name('services.save');
            Route::get('/kapster', [SettingsController::class, 'barbers'])->name('barbers');
            Route::post('/kapster/{barber?}', [SettingsController::class, 'saveBarber'])->name('barbers.save');
            Route::get('/cabang', [SettingsController::class, 'branches'])->name('branches');
            Route::post('/cabang/{branch:id?}', [SettingsController::class, 'saveBranch'])->name('branches.save');
            Route::get('/pengguna', [SettingsController::class, 'users'])->name('users');
            Route::post('/pengguna/{user?}', [SettingsController::class, 'saveUser'])->name('users.save');
            Route::delete('/pengguna/{user}', [SettingsController::class, 'deleteUser'])->name('users.delete');
            Route::get('/laporan', [SettingsController::class, 'report'])->name('report');
            Route::get('/whatsapp', [SettingsController::class, 'waLog'])->name('walog');
        });
    });
});
