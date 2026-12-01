<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Dashboard\DashboardAuthController;
use App\Http\Controllers\Dashboard\LeaveApprovalController;
use App\Http\Controllers\Dashboard\JasmedManagementController;
use App\Http\Controllers\Dashboard\AnnouncementManagementController;
use App\Http\Controllers\Dashboard\PatientScheduleController;
use App\Http\Controllers\Dashboard\AuditLogController;

// Redirect root sesuai peran pengguna
Route::get('/', function () {
    if (Auth::check() && !Auth::user()->isDoctor()) {
        return redirect()->route(Auth::user()->defaultDashboardRoute());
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

// Rute Dasbor Terproteksi (Memerlukan autentikasi web & auth + RBAC per modul)
Route::prefix('dasbor')->name('dashboard.')->middleware(['web', 'auth'])->group(function () {
    Route::get('/', fn () => redirect()->route(Auth::user()->defaultDashboardRoute()));

    // Persetujuan Cuti 2 Level (L1 SDM, L2 Direksi, Admin IT)
    Route::middleware('ability:leaves')->group(function () {
        Route::get('/cuti', [LeaveApprovalController::class, 'index'])->name('leaves.index');
        Route::get('/cuti/{id}/lampiran', [LeaveApprovalController::class, 'downloadAttachment'])->name('leaves.attachment');
    });

    Route::middleware('ability:leaves_l1')->group(function () {
        Route::post('/cuti/{id}/setujui-l1', [LeaveApprovalController::class, 'approveL1'])->name('leaves.approve-l1');
        Route::post('/cuti/{id}/tolak-l1', [LeaveApprovalController::class, 'rejectL1'])->name('leaves.reject-l1');
    });

    Route::middleware('ability:leaves_l2')->group(function () {
        Route::post('/cuti/{id}/setujui-l2', [LeaveApprovalController::class, 'approveL2'])->name('leaves.approve-l2');
        Route::post('/cuti/{id}/tolak-l2', [LeaveApprovalController::class, 'rejectL2'])->name('leaves.reject-l2');
    });

    // Manajemen Real Bill Jasmed (Khusus Keuangan & Admin IT)
    Route::middleware('ability:jasmed')->group(function () {
        Route::get('/jasmed', [JasmedManagementController::class, 'index'])->name('jasmed.index');
        Route::patch('/jasmed/{id}/verifikasi', [JasmedManagementController::class, 'verify'])->name('jasmed.verify');
        Route::patch('/jasmed/{id}/cairkan', [JasmedManagementController::class, 'disburse'])->name('jasmed.disburse');
    });

    // Pengumuman RS (Khusus L2 Direksi & Admin IT)
    Route::middleware('ability:announcements')->group(function () {
        Route::get('/pengumuman', [AnnouncementManagementController::class, 'index'])->name('announcements.index');
        Route::post('/pengumuman', [AnnouncementManagementController::class, 'store'])->name('announcements.store');
        Route::patch('/pengumuman/{id}', [AnnouncementManagementController::class, 'update'])->name('announcements.update');
        Route::delete('/pengumuman/{id}', [AnnouncementManagementController::class, 'destroy'])->name('announcements.destroy');
    });

    // Manajemen Jadwal Pasien / Visite (Khusus L2 Direksi & Admin IT)
    Route::middleware('ability:patients')->group(function () {
        Route::get('/jadwal-pasien', [PatientScheduleController::class, 'index'])->name('patients.index');
        Route::post('/jadwal-pasien', [PatientScheduleController::class, 'store'])->name('patients.store');
        Route::patch('/jadwal-pasien/{id}', [PatientScheduleController::class, 'update'])->name('patients.update');
        Route::delete('/jadwal-pasien/{id}', [PatientScheduleController::class, 'destroy'])->name('patients.destroy');
    });

    // Catatan Audit (Khusus Administrator IT)
    Route::middleware('ability:audit')->group(function () {
        Route::get('/catatan-audit', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
