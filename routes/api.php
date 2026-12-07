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
        Route::get('/home', [DashboardController::class, 'home'])->name('home');
        Route::get('/notifications', [DashboardController::class, 'notifications'])->name('notifications.index');
        Route::patch('/notifications/{id}/read', [DashboardController::class, 'markNotificationAsRead'])->name('notifications.read');
        Route::patch('/notifications/read-all', [DashboardController::class, 'markAllNotificationsAsRead'])->name('notifications.read-all');

        Route::get('/leaves', [DashboardController::class, 'leaves'])
            ->middleware('permission:leave:view')->name('leaves.index');
        Route::patch('/leaves/{id}', [DashboardController::class, 'updateLeave'])
            ->middleware('permission:leave:delete')->name('leaves.update');
        Route::delete('/leaves/{id}', [DashboardController::class, 'destroyLeave'])
            ->middleware('permission:leave:delete')->name('leaves.destroy');
        Route::post('/leaves/{id}/approve-l1', [DashboardController::class, 'approveL1'])
            ->middleware('permission:leave:approve:manager')->name('leaves.approve-l1');
        Route::post('/leaves/{id}/reject-l1', [DashboardController::class, 'rejectL1'])
            ->middleware('permission:leave:approve:manager')->name('leaves.reject-l1');
        Route::post('/leaves/{id}/approve-l2', [DashboardController::class, 'approveL2'])
            ->middleware('permission:leave:approve:director')->name('leaves.approve-l2');
        Route::post('/leaves/{id}/reject-l2', [DashboardController::class, 'rejectL2'])
            ->middleware('permission:leave:approve:director')->name('leaves.reject-l2');

        Route::middleware('permission:jasmed:view')->group(function () {
            Route::get('/jasmed', [DashboardController::class, 'jasmed'])->name('jasmed.index');
            Route::post('/jasmed', [DashboardController::class, 'storeJasmed'])->middleware('permission:jasmed:create')->name('jasmed.store');
            Route::patch('/jasmed/{id}', [DashboardController::class, 'updateJasmed'])->middleware('permission:jasmed:edit')->name('jasmed.update');
            Route::delete('/jasmed/{id}', [DashboardController::class, 'destroyJasmed'])->middleware('permission:jasmed:delete')->name('jasmed.destroy');
            Route::patch('/jasmed/{id}/verify', [DashboardController::class, 'verifyJasmed'])->middleware('permission:jasmed:verify')->name('jasmed.verify');
            Route::patch('/jasmed/{id}/disburse', [DashboardController::class, 'disburseJasmed'])->middleware('permission:jasmed:disburse')->name('jasmed.disburse');
        });

        Route::middleware('permission:patient:view')->group(function () {
            Route::get('/patients', [DashboardController::class, 'patients'])->name('patients.index');
            Route::post('/patients', [DashboardController::class, 'storePatient'])->middleware('permission:patient:create')->name('patients.store');
            Route::patch('/patients/{id}', [DashboardController::class, 'updatePatient'])->middleware('permission:patient:edit')->name('patients.update');
            Route::delete('/patients/{id}', [DashboardController::class, 'destroyPatient'])->middleware('permission:patient:delete')->name('patients.destroy');
        });

        Route::middleware('permission:visit:view')->group(function () {
            Route::get('/visits', [DashboardController::class, 'visits'])->name('visits.index');
            Route::post('/visits', [DashboardController::class, 'storeVisit'])->middleware('permission:visit:create')->name('visits.store');
            Route::patch('/visits/{id}', [DashboardController::class, 'updateVisit'])->middleware('permission:visit:edit')->name('visits.update');
            Route::delete('/visits/{id}', [DashboardController::class, 'destroyVisit'])->middleware('permission:visit:delete')->name('visits.destroy');
        });

        Route::middleware('permission:doctor:view')->group(function () {
            Route::get('/doctors', [DashboardController::class, 'doctors'])->name('doctors.index');
            Route::post('/doctors', [DashboardController::class, 'storeDoctor'])->middleware('permission:doctor:create')->name('doctors.store');
            Route::patch('/doctors/{id}', [DashboardController::class, 'updateDoctor'])->middleware('permission:doctor:edit')->name('doctors.update');
            Route::delete('/doctors/{id}', [DashboardController::class, 'destroyDoctor'])->middleware('permission:doctor:delete')->name('doctors.destroy');
        });

        Route::middleware('permission:user:view')->group(function () {
            Route::get('/users', [DashboardController::class, 'users'])->name('users.index');
            Route::post('/users', [DashboardController::class, 'storeUser'])->middleware('permission:user:create')->name('users.store');
            Route::patch('/users/{id}', [DashboardController::class, 'updateUser'])->middleware('permission:user:edit')->name('users.update');
            Route::delete('/users/{id}', [DashboardController::class, 'destroyUser'])->middleware('permission:user:delete')->name('users.destroy');
        });

        Route::middleware('permission:role:view')->group(function () {
            Route::get('/roles', [DashboardController::class, 'roles'])->name('roles.index');
            Route::post('/roles', [DashboardController::class, 'storeRole'])->middleware('permission:role:create')->name('roles.store');
            Route::patch('/roles/{id}', [DashboardController::class, 'updateRole'])->middleware('permission:role:edit')->name('roles.update');
            Route::delete('/roles/{id}', [DashboardController::class, 'destroyRole'])->middleware('permission:role:delete')->name('roles.destroy');
        });
    });
});
