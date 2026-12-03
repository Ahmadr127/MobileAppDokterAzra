<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\JasmedController;
use App\Http\Controllers\Api\V1\LeaveController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\VisitController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    // Portal Dokter API
    Route::middleware(['auth:sanctum', 'permission:portal:doctor'])->group(function () {
        Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
        Route::patch('/visits/{visit}/complete', [VisitController::class, 'complete'])->name('visits.complete');

        Route::get('/jasmed', [JasmedController::class, 'index'])->name('jasmed.index');

        Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
        Route::get('/doctors/replacements', [LeaveController::class, 'replacements'])->name('doctors.replacements');
        Route::post('/leaves', [LeaveController::class, 'store'])
            ->middleware('permission:leave:create')
            ->name('leaves.store');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        Route::get('/account', [AccountController::class, 'show'])->name('account.show');
        Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
    });

    // Dashboard Operasional API (Manajer, Direktur, Admin)
    Route::prefix('dashboard')->name('dashboard.')->middleware(['auth:sanctum', 'permission:dashboard:view'])->group(function () {
        Route::get('/leaves', [DashboardController::class, 'leaves'])->name('leaves.index');
        Route::patch('/leaves/{id}', [DashboardController::class, 'updateLeave'])->name('leaves.update');
        Route::delete('/leaves/{id}', [DashboardController::class, 'destroyLeave'])->name('leaves.destroy');
        Route::post('/leaves/{id}/approve-l1', [DashboardController::class, 'approveL1'])
            ->middleware('permission:leave:approve:manager')->name('leaves.approve-l1');
        Route::post('/leaves/{id}/reject-l1', [DashboardController::class, 'rejectL1'])
            ->middleware('permission:leave:approve:manager')->name('leaves.reject-l1');
        Route::post('/leaves/{id}/approve-l2', [DashboardController::class, 'approveL2'])
            ->middleware('permission:leave:approve:director')->name('leaves.approve-l2');
        Route::post('/leaves/{id}/reject-l2', [DashboardController::class, 'rejectL2'])
            ->middleware('permission:leave:approve:director')->name('leaves.reject-l2');

        Route::get('/jasmed', [DashboardController::class, 'jasmed'])->name('jasmed.index');
        Route::post('/jasmed', [DashboardController::class, 'storeJasmed'])->name('jasmed.store');
        Route::patch('/jasmed/{id}', [DashboardController::class, 'updateJasmed'])->name('jasmed.update');
        Route::delete('/jasmed/{id}', [DashboardController::class, 'destroyJasmed'])->name('jasmed.destroy');
        Route::patch('/jasmed/{id}/verify', [DashboardController::class, 'verifyJasmed'])->name('jasmed.verify');
        Route::patch('/jasmed/{id}/disburse', [DashboardController::class, 'disburseJasmed'])->name('jasmed.disburse');

        Route::get('/patients', [DashboardController::class, 'patients'])->name('patients.index');
        Route::post('/patients', [DashboardController::class, 'storePatient'])->name('patients.store');
        Route::patch('/patients/{id}', [DashboardController::class, 'updatePatient'])->name('patients.update');
        Route::delete('/patients/{id}', [DashboardController::class, 'destroyPatient'])->name('patients.destroy');

        Route::get('/visits', [DashboardController::class, 'visits'])->name('visits.index');
        Route::post('/visits', [DashboardController::class, 'storeVisit'])->name('visits.store');
        Route::patch('/visits/{id}', [DashboardController::class, 'updateVisit'])->name('visits.update');
        Route::delete('/visits/{id}', [DashboardController::class, 'destroyVisit'])->name('visits.destroy');

        Route::get('/doctors', [DashboardController::class, 'doctors'])->name('doctors.index');
        Route::post('/doctors', [DashboardController::class, 'storeDoctor'])->name('doctors.store');
        Route::patch('/doctors/{id}', [DashboardController::class, 'updateDoctor'])->name('doctors.update');
        Route::delete('/doctors/{id}', [DashboardController::class, 'destroyDoctor'])->name('doctors.destroy');
    });
});
