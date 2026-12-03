<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\VisitController;
use App\Http\Controllers\Web\JasmedController;
use App\Http\Controllers\Web\LeaveController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Dashboard\DashboardNotificationController;
use App\Http\Controllers\Dashboard\LeaveApprovalController;
use App\Http\Controllers\Dashboard\JasmedManagementController;
use App\Http\Controllers\Dashboard\PatientScheduleController;
use App\Http\Controllers\Dashboard\DoctorManagementController;
use App\Http\Controllers\Dashboard\RoleManagementController;
use App\Http\Controllers\Dashboard\UserManagementController;

// Redirect root to splash screen
Route::get('/', function () {
    return redirect()->route('splash');
});

// Splash Screen
Route::get('/splash', [AuthController::class, 'showSplash'])->name('splash');

// Autentikasi Terpadu (1 Halaman Login untuk Dokter, Admin, Manajer, dan Direktur)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/masuk', fn () => redirect()->route('login'));
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Portal Dokter (Khusus Permission: portal.doctor)
Route::middleware(['web', 'auth', 'permission:portal.doctor'])->group(function () {
    Route::get('/beranda', [HomeController::class, 'index'])->name('home');

    // Pasien & Visit
    Route::get('/pasien', [VisitController::class, 'index'])->name('patients.index');
    Route::patch('/visit/{visit}/selesai', [VisitController::class, 'complete'])->name('patients.complete');

    // Real Bill Jasmed
    Route::get('/jasmed', [JasmedController::class, 'index'])->name('jasmed.index');
    Route::post('/jasmed/toggle-mask', [JasmedController::class, 'toggleMask'])->name('jasmed.toggle-mask');

    // Cuti & Pengajuan Cuti
    Route::get('/cuti', [LeaveController::class, 'index'])->name('leaves.index');
    Route::get('/cuti/{id}/surat', [LeaveController::class, 'letter'])->name('leaves.letter');
    Route::middleware('permission:leaves.create')->group(function () {
        Route::get('/cuti/ajukan', [LeaveController::class, 'create'])->name('leaves.create');
        Route::post('/cuti', [LeaveController::class, 'store'])->name('leaves.store');
    });

    // Notifikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{id}/baca', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Akun & Profil Dokter
    Route::get('/akun', [AccountController::class, 'index'])->name('account.index');
    Route::patch('/akun', [AccountController::class, 'update'])->name('account.update');
    Route::get('/pengaturan', fn () => redirect()->route('account.index'));
});

// Rute Web Dashboard (Khusus Permission: dashboard.access — Admin, Manajer, & Direktur)
Route::prefix('dasbor')->name('dashboard.')->middleware(['web', 'auth', 'permission:dashboard.access'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard.leaves.index'));

    // Notifikasi Staf Dashboard (Admin, Manajer, Direktur)
    Route::get('/notifikasi', [DashboardNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{id}/baca', [DashboardNotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifikasi/baca-semua', [DashboardNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Persetujuan Cuti 2 Level (L1 Manajer, L2 Direktur) & Kelola Cuti (Admin)
    Route::middleware('permission:leaves.view_dashboard')->group(function () {
        Route::get('/cuti', [LeaveApprovalController::class, 'index'])->name('leaves.index');
        Route::get('/cuti/{id}/lampiran', [LeaveApprovalController::class, 'downloadAttachment'])->name('leaves.attachment');
        Route::get('/cuti/{id}/surat', [LeaveApprovalController::class, 'letter'])->name('leaves.letter');
    });

    Route::middleware('permission:leaves.manage')->group(function () {
        Route::patch('/cuti/{id}', [LeaveApprovalController::class, 'update'])->name('leaves.update');
        Route::delete('/cuti/{id}', [LeaveApprovalController::class, 'destroy'])->name('leaves.destroy');
    });

    Route::middleware('permission:leaves.approve_l1')->group(function () {
        Route::post('/cuti/{id}/setujui-l1', [LeaveApprovalController::class, 'approveL1'])->name('leaves.approve-l1');
        Route::post('/cuti/{id}/tolak-l1', [LeaveApprovalController::class, 'rejectL1'])->name('leaves.reject-l1');
    });

    Route::middleware('permission:leaves.approve_l2')->group(function () {
        Route::post('/cuti/{id}/setujui-l2', [LeaveApprovalController::class, 'approveL2'])->name('leaves.approve-l2');
        Route::post('/cuti/{id}/tolak-l2', [LeaveApprovalController::class, 'rejectL2'])->name('leaves.reject-l2');
    });

    // Manajemen Real Bill Jasmed (Khusus Admin: jasmed.manage)
    Route::middleware('permission:jasmed.manage')->group(function () {
        Route::get('/jasmed', [JasmedManagementController::class, 'index'])->name('jasmed.index');
        Route::post('/jasmed', [JasmedManagementController::class, 'store'])->name('jasmed.store');
        Route::patch('/jasmed/{id}', [JasmedManagementController::class, 'update'])->name('jasmed.update');
        Route::delete('/jasmed/{id}', [JasmedManagementController::class, 'destroy'])->name('jasmed.destroy');
        Route::patch('/jasmed/{id}/verifikasi', [JasmedManagementController::class, 'verify'])->name('jasmed.verify');
        Route::patch('/jasmed/{id}/cairkan', [JasmedManagementController::class, 'disburse'])->name('jasmed.disburse');
    });

    // Manajemen Data Master Pasien (Khusus Admin: patients.manage)
    Route::middleware('permission:patients.manage')->group(function () {
        Route::get('/pasien', [PatientScheduleController::class, 'patientsIndex'])->name('patients.master.index');
        Route::post('/pasien', [PatientScheduleController::class, 'storePatient'])->name('patients.master.store');
        Route::patch('/pasien/{id}', [PatientScheduleController::class, 'updatePatient'])->name('patients.master.update');
        Route::delete('/pasien/{id}', [PatientScheduleController::class, 'destroyPatient'])->name('patients.master.destroy');
    });

    // Manajemen Jadwal Visite (Khusus Admin: visits.manage)
    Route::middleware('permission:visits.manage')->group(function () {
        Route::get('/jadwal-pasien', [PatientScheduleController::class, 'index'])->name('patients.index');
        Route::post('/jadwal-pasien', [PatientScheduleController::class, 'store'])->name('patients.store');
        Route::patch('/jadwal-pasien/{id}', [PatientScheduleController::class, 'update'])->name('patients.update');
        Route::delete('/jadwal-pasien/{id}', [PatientScheduleController::class, 'destroy'])->name('patients.destroy');
    });

    // Manajemen Akun & Profil Dokter (Khusus Admin: doctors.manage)
    Route::middleware('permission:doctors.manage')->group(function () {
        Route::get('/dokter', [DoctorManagementController::class, 'index'])->name('doctors.index');
        Route::post('/dokter', [DoctorManagementController::class, 'store'])->name('doctors.store');
        Route::patch('/dokter/{id}', [DoctorManagementController::class, 'update'])->name('doctors.update');
        Route::delete('/dokter/{id}', [DoctorManagementController::class, 'destroy'])->name('doctors.destroy');
    });

    // Manajemen Role & Permission (Khusus Admin: roles.manage)
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleManagementController::class, 'store'])->name('roles.store');
        Route::patch('/roles/{id}', [RoleManagementController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{id}', [RoleManagementController::class, 'destroy'])->name('roles.destroy');
    });

    // Manajemen Akun User & Penetapan Role (Khusus Admin: users.manage)
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::patch('/users/{id}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{id}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });
});
