<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\VisitController;
use App\Http\Controllers\Web\JasmedController;
use App\Http\Controllers\Web\LeaveController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\AccountController;

// Redirect root to splash screen
Route::get('/', function () {
    return redirect()->route('splash');
});

// Splash & Onboarding
Route::get('/splash', [AuthController::class, 'showSplash'])->name('splash');
Route::get('/onboarding', [AuthController::class, 'showOnboarding'])->name('onboarding');

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Doctor Routes
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/beranda', [HomeController::class, 'index'])->name('home');

    // Pasien & Visit
    Route::get('/pasien', [VisitController::class, 'index'])->name('patients.index');
    Route::patch('/visit/{visit}/selesai', [VisitController::class, 'complete'])->name('patients.complete');

    // Real Bill Jasmed
    Route::get('/jasmed', [JasmedController::class, 'index'])->name('jasmed.index');
    Route::post('/jasmed/toggle-mask', [JasmedController::class, 'toggleMask'])->name('jasmed.toggle-mask');

    // Cuti & Pengajuan Cuti
    Route::get('/cuti', [LeaveController::class, 'index'])->name('leaves.index');
    Route::get('/cuti/ajukan', [LeaveController::class, 'create'])->name('leaves.create');
    Route::post('/cuti', [LeaveController::class, 'store'])->name('leaves.store');

    // Notifikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{id}/baca', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Akun & Profil Dokter
    Route::get('/akun', [AccountController::class, 'index'])->name('account.index');
    Route::patch('/akun', [AccountController::class, 'update'])->name('account.update');
    Route::get('/pengaturan', fn() => redirect()->route('account.index'));
});
