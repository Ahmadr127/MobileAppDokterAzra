<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Dashboard\DashboardAuthController;
use App\Http\Controllers\Dashboard\LeaveApprovalController;
use App\Http\Controllers\Dashboard\JasmedManagementController;
use App\Http\Controllers\Dashboard\AnnouncementManagementController;
use App\Http\Controllers\Dashboard\AuditLogController;

// Redirect root to dashboard leaves or login
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard.leaves.index');
    }
    return redirect()->route('dashboard.login');
});

// Autentikasi
Route::get('/dasbor/masuk', [DashboardAuthController::class, 'showLogin'])->name('dashboard.login');
Route::post('/dasbor/masuk', [DashboardAuthController::class, 'login'])->name('dashboard.login.post');
Route::post('/dasbor/keluar', [DashboardAuthController::class, 'logout'])->name('dashboard.logout');

// Alias route 'login' dan '/masuk' agar redirect bawaan Laravel berjalan lancar
Route::get('/login', fn () => redirect()->route('dashboard.login'))->name('login');
Route::get('/masuk', fn () => redirect()->route('dashboard.login'));

// Rute Dasbor Terproteksi (Memerlukan autentikasi web & auth)
Route::prefix('dasbor')->name('dashboard.')->middleware(['web', 'auth'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard.leaves.index'));

    // Persetujuan Cuti 2 Level
    Route::get('/cuti', [LeaveApprovalController::class, 'index'])->name('leaves.index');
    Route::post('/cuti/{id}/setujui-l1', [LeaveApprovalController::class, 'approveL1'])->name('leaves.approve-l1');
    Route::post('/cuti/{id}/tolak-l1', [LeaveApprovalController::class, 'rejectL1'])->name('leaves.reject-l1');
    Route::post('/cuti/{id}/setujui-l2', [LeaveApprovalController::class, 'approveL2'])->name('leaves.approve-l2');
    Route::post('/cuti/{id}/tolak-l2', [LeaveApprovalController::class, 'rejectL2'])->name('leaves.reject-l2');
    Route::get('/cuti/{id}/lampiran', [LeaveApprovalController::class, 'downloadAttachment'])->name('leaves.attachment');

    // Manajemen Real Bill Jasmed
    Route::get('/jasmed', [JasmedManagementController::class, 'index'])->name('jasmed.index');
    Route::patch('/jasmed/{id}/verifikasi', [JasmedManagementController::class, 'verify'])->name('jasmed.verify');
    Route::patch('/jasmed/{id}/cairkan', [JasmedManagementController::class, 'disburse'])->name('jasmed.disburse');

    // Pengumuman RS
    Route::get('/pengumuman', [AnnouncementManagementController::class, 'index'])->name('announcements.index');
    Route::post('/pengumuman', [AnnouncementManagementController::class, 'store'])->name('announcements.store');

    // Catatan Audit
    Route::get('/catatan-audit', [AuditLogController::class, 'index'])->name('audit.index');
});
