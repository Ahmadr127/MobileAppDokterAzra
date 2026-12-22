<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\SsoAuthController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\VisitController;
use App\Http\Controllers\Web\JasmedController;
use App\Http\Controllers\Web\LeaveController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Dashboard\AuditLogController;
use App\Http\Controllers\Dashboard\DashboardHomeController;
use App\Http\Controllers\Dashboard\DashboardNotificationController;
use App\Http\Controllers\Dashboard\LeaveApprovalController;
use App\Http\Controllers\Dashboard\LeaveReportController;
use App\Http\Controllers\Dashboard\JasmedManagementController;
use App\Http\Controllers\Dashboard\PatientScheduleController;
use App\Http\Controllers\Dashboard\RoleManagementController;
use App\Http\Controllers\Dashboard\UserManagementController;
use App\Http\Controllers\Dashboard\WorkflowManagementController;

// Redirect root to splash screen
Route::get('/', function () {
    return redirect()->route('splash');
});

// Splash Screen
Route::get('/splash', [AuthController::class, 'showSplash'])->name('splash');

// Autentikasi Terpadu (1 Halaman Login untuk Dokter, Admin, Manajer, dan Direktur)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/masuk', fn () => redirect()->route('login'));
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Autentikasi SSO (Main SSO OAuth2 Authorization Code)
Route::get('/auth/sso/redirect', [SsoAuthController::class, 'redirect'])->middleware('web')->name('auth.sso.redirect');
Route::get('/auth/sso/callback', [SsoAuthController::class, 'callback'])->middleware('web')->name('auth.sso.callback');
Route::get('/auth/sso-callback', [SsoAuthController::class, 'callback'])->middleware('web');

// Rute Portal Dokter (Khusus Permission: portal:doctor)
Route::middleware(['web', 'auth', 'permission:portal:doctor'])->group(function () {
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
    Route::middleware('permission:leave:create')->group(function () {
        Route::get('/cuti/ajukan', [LeaveController::class, 'create'])->name('leaves.create');
        Route::get('/cuti/dokter-pengganti', [LeaveController::class, 'searchReplacementDoctors'])->name('leaves.replacement-doctors');
        Route::post('/cuti', [LeaveController::class, 'store'])->name('leaves.store');
        Route::delete('/cuti/{id}/batal', [LeaveController::class, 'cancel'])->name('leaves.cancel');
    });
    Route::middleware('permission:leave:approve_ksm')->group(function () {
        Route::post('/cuti/{id}/ksm-approve', [LeaveController::class, 'approveByKsm'])->name('leaves.ksm-approve');
        Route::post('/cuti/{id}/ksm-reject', [LeaveController::class, 'rejectByKsm'])->name('leaves.ksm-reject');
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

// Rute Web Dashboard (Khusus Permission: dashboard:view — Admin, Manajer, & Direktur)
Route::prefix('dashboard')->name('dashboard.')->middleware(['web', 'auth', 'permission:dashboard:view'])->group(function () {
    Route::get('/', [DashboardHomeController::class, 'index'])->name('home');

    // Notifikasi Staf Dashboard (Admin, Manajer, Direktur)
    Route::get('/notifikasi', [DashboardNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{id}/baca', [DashboardNotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifikasi/baca-semua', [DashboardNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Persetujuan Cuti Dinamis (Universal Approve/Reject) & Hapus Cuti Pending (Admin)
    Route::middleware('permission:leave:view')->group(function () {
        Route::get('/cuti', [LeaveApprovalController::class, 'index'])->name('leaves.index');
        Route::get('/cuti/{id}', [LeaveApprovalController::class, 'show'])->name('leaves.show');
        Route::get('/cuti/{id}/lampiran', [LeaveApprovalController::class, 'downloadAttachment'])->name('leaves.attachment');
        Route::get('/cuti/{id}/surat', [LeaveApprovalController::class, 'letter'])->name('leaves.letter');
    });

    Route::delete('/cuti/{id}', [LeaveApprovalController::class, 'destroy'])
        ->middleware('permission:leave:delete')
        ->name('leaves.destroy');

    Route::middleware('permission:leave:approve')->group(function () {
        Route::post('/cuti/{id}/approve', [LeaveApprovalController::class, 'approve'])->name('leaves.approve');
        Route::post('/cuti/{id}/reject', [LeaveApprovalController::class, 'reject'])->name('leaves.reject');
    });

    Route::middleware('permission:leave:report')->group(function () {
        Route::get('/laporan-cuti', [LeaveReportController::class, 'index'])->name('leave-reports.index');
        Route::get('/laporan-cuti/pdf', [LeaveReportController::class, 'exportPdf'])->name('leave-reports.pdf');
        Route::get('/laporan-cuti/excel', [LeaveReportController::class, 'exportExcel'])->name('leave-reports.excel');
    });

    // Kelola Workflow Approval Dinamis (Granular: workflow:*)
    Route::get('/workflows', [WorkflowManagementController::class, 'index'])->middleware('permission:workflow:view')->name('workflows.index');
    Route::get('/workflows/create', [WorkflowManagementController::class, 'create'])->middleware('permission:workflow:create')->name('workflows.create');
    Route::post('/workflows', [WorkflowManagementController::class, 'store'])->middleware('permission:workflow:create')->name('workflows.store');
    Route::get('/workflows/{id}', [WorkflowManagementController::class, 'show'])->middleware('permission:workflow:view')->name('workflows.show');
    Route::get('/workflows/{id}/edit', [WorkflowManagementController::class, 'edit'])->middleware('permission:workflow:edit')->name('workflows.edit');
    Route::patch('/workflows/{id}', [WorkflowManagementController::class, 'update'])->middleware('permission:workflow:edit')->name('workflows.update');
    Route::patch('/workflows/{id}/default', [WorkflowManagementController::class, 'setDefault'])->middleware('permission:workflow:edit')->name('workflows.set-default');
    Route::delete('/workflows/{id}', [WorkflowManagementController::class, 'destroy'])->middleware('permission:workflow:delete')->name('workflows.destroy');

    // Manajemen Real Bill Jasmed (Granular: jasmed:*)
    Route::get('/jasmed', [JasmedManagementController::class, 'index'])->middleware('permission:jasmed:view')->name('jasmed.index');
    Route::get('/jasmed/cari-pasien', [JasmedManagementController::class, 'searchPatients'])->middleware('permission:jasmed:create')->name('jasmed.search-patients');
    Route::get('/jasmed/cari-dokter', [JasmedManagementController::class, 'searchDoctors'])->middleware('permission:jasmed:create')->name('jasmed.search-doctors');
    Route::post('/jasmed', [JasmedManagementController::class, 'store'])->middleware('permission:jasmed:create')->name('jasmed.store');
    Route::patch('/jasmed/{id}', [JasmedManagementController::class, 'update'])->middleware('permission:jasmed:edit')->name('jasmed.update');
    Route::delete('/jasmed/{id}', [JasmedManagementController::class, 'destroy'])->middleware('permission:jasmed:delete')->name('jasmed.destroy');
    Route::patch('/jasmed/{id}/verifikasi', [JasmedManagementController::class, 'verify'])->middleware('permission:jasmed:verify')->name('jasmed.verify');
    Route::patch('/jasmed/{id}/cairkan', [JasmedManagementController::class, 'disburse'])->middleware('permission:jasmed:disburse')->name('jasmed.disburse');

    // Manajemen Data Master Pasien (Granular: patient:*)
    Route::get('/pasien', [PatientScheduleController::class, 'patientsIndex'])->middleware('permission:patient:view')->name('patients.master.index');
    Route::post('/pasien', [PatientScheduleController::class, 'storePatient'])->middleware('permission:patient:create')->name('patients.master.store');
    Route::patch('/pasien/{id}', [PatientScheduleController::class, 'updatePatient'])->middleware('permission:patient:edit')->name('patients.master.update');
    Route::delete('/pasien/{id}', [PatientScheduleController::class, 'destroyPatient'])->middleware('permission:patient:delete')->name('patients.master.destroy');

    // Manajemen Jadwal Visite (Granular: visit:*)
    Route::get('/jadwal-pasien', [PatientScheduleController::class, 'index'])->middleware('permission:visit:view')->name('patients.index');
    Route::get('/jadwal-pasien/cari-pasien', [PatientScheduleController::class, 'searchPatients'])->middleware('permission:visit:create')->name('patients.search-patients');
    Route::get('/jadwal-pasien/cari-dokter', [PatientScheduleController::class, 'searchDoctors'])->middleware('permission:visit:create')->name('patients.search-doctors');
    Route::post('/jadwal-pasien', [PatientScheduleController::class, 'store'])->middleware('permission:visit:create')->name('patients.store');
    Route::patch('/jadwal-pasien/{id}', [PatientScheduleController::class, 'update'])->middleware('permission:visit:edit')->name('patients.update');
    Route::delete('/jadwal-pasien/{id}', [PatientScheduleController::class, 'destroy'])->middleware('permission:visit:delete')->name('patients.destroy');

    // Manajemen Role & Permission (Granular: role:*)
    Route::get('/roles', [RoleManagementController::class, 'index'])->middleware('permission:role:view')->name('roles.index');
    Route::get('/roles/options', [RoleManagementController::class, 'options'])->middleware('permission:role:view|user:create|user:edit')->name('roles.options');
    Route::get('/roles/create', [RoleManagementController::class, 'create'])->middleware('permission:role:create')->name('roles.create');
    Route::post('/roles', [RoleManagementController::class, 'store'])->middleware('permission:role:create')->name('roles.store');
    Route::get('/roles/{id}/edit', [RoleManagementController::class, 'edit'])->middleware('permission:role:edit')->name('roles.edit');
    Route::patch('/roles/{id}', [RoleManagementController::class, 'update'])->middleware('permission:role:edit')->name('roles.update');
    Route::delete('/roles/{id}', [RoleManagementController::class, 'destroy'])->middleware('permission:role:delete')->name('roles.destroy');

    // Manajemen Akun User & Penetapan Role (Granular: user:*)
    Route::get('/users', [UserManagementController::class, 'index'])->middleware('permission:user:view')->name('users.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->middleware('permission:user:create')->name('users.create');
    Route::post('/users', [UserManagementController::class, 'store'])->middleware('permission:user:create')->name('users.store');
    Route::get('/users/{id}/edit', [UserManagementController::class, 'edit'])->middleware('permission:user:edit')->name('users.edit');
    Route::patch('/users/{id}', [UserManagementController::class, 'update'])->middleware('permission:user:edit')->name('users.update');
    Route::patch('/users/{id}/restore', [UserManagementController::class, 'restore'])->middleware('permission:user:restore')->name('users.restore');
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy'])->middleware('permission:user:delete')->name('users.destroy');

    // Audit Log Sistem (Granular: audit_log:view)
    Route::get('/audit-log', [AuditLogController::class, 'index'])->middleware('permission:audit_log:view')->name('audit-logs.index');
});
