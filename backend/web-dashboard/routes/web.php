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

// Authentication
Route::get('/dashboard/login', [DashboardAuthController::class, 'showLogin'])->name('dashboard.login');
Route::post('/dashboard/login', [DashboardAuthController::class, 'login'])->name('dashboard.login.post');
Route::post('/dashboard/logout', [DashboardAuthController::class, 'logout'])->name('dashboard.logout');

// Alias route 'login' to 'dashboard.login' for standard Laravel auth redirections
Route::get('/login', fn () => redirect()->route('dashboard.login'))->name('login');

// Protected Dashboard Routes (Memerlukan autentikasi web & auth)
Route::prefix('dashboard')->name('dashboard.')->middleware(['web', 'auth'])->group(function () {
    // Approval Cuti 2 Level
    Route::get('/leaves', [LeaveApprovalController::class, 'index'])->name('leaves.index');
    Route::post('/leaves/{id}/approve-l1', [LeaveApprovalController::class, 'approveL1'])->name('leaves.approve-l1');
    Route::post('/leaves/{id}/reject-l1', [LeaveApprovalController::class, 'rejectL1'])->name('leaves.reject-l1');
    Route::post('/leaves/{id}/approve-l2', [LeaveApprovalController::class, 'approveL2'])->name('leaves.approve-l2');
    Route::post('/leaves/{id}/reject-l2', [LeaveApprovalController::class, 'rejectL2'])->name('leaves.reject-l2');
    Route::get('/leaves/{id}/attachment', [LeaveApprovalController::class, 'downloadAttachment'])->name('leaves.attachment');

    // Manajemen Real Bill Jasmed
    Route::get('/jasmed', [JasmedManagementController::class, 'index'])->name('jasmed.index');
    Route::patch('/jasmed/{id}/verify', [JasmedManagementController::class, 'verify'])->name('jasmed.verify');
    Route::patch('/jasmed/{id}/disburse', [JasmedManagementController::class, 'disburse'])->name('jasmed.disburse');

    // Pengumuman RS
    Route::get('/announcements', [AnnouncementManagementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [AnnouncementManagementController::class, 'store'])->name('announcements.store');

    // Audit Log
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
});
