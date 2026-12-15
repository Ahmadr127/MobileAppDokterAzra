<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\DoctorPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::patch('/account/settings', [AuthController::class, 'updateSettings']);

        // Portal Dokter & Ketua KSM
        Route::prefix('doctor')->middleware('permission:portal:doctor')->group(function () {
            Route::get('/home', [DoctorPortalController::class, 'home']);
            Route::get('/visits', [DoctorPortalController::class, 'visits']);
            Route::patch('/visits/{id}/status', [DoctorPortalController::class, 'updateVisitStatus']);
            Route::get('/jasmed', [DoctorPortalController::class, 'jasmed']);

            Route::get('/leaves', [DoctorPortalController::class, 'leaves']);
            Route::get('/leaves/replacement-doctors', [DoctorPortalController::class, 'replacementDoctors'])
                ->middleware('permission:leave:create');
            Route::post('/leaves', [DoctorPortalController::class, 'storeLeave'])
                ->middleware('permission:leave:create');
            Route::delete('/leaves/{id}/cancel', [DoctorPortalController::class, 'cancelLeave'])
                ->middleware('permission:leave:create');

            Route::post('/leaves/{id}/ksm-approve', [DoctorPortalController::class, 'approveByKsm'])
                ->middleware('permission:leave:approve_ksm');
            Route::post('/leaves/{id}/ksm-reject', [DoctorPortalController::class, 'rejectByKsm'])
                ->middleware('permission:leave:approve_ksm');

            Route::get('/notifications', [DoctorPortalController::class, 'notifications']);
            Route::patch('/notifications/read-all', [DoctorPortalController::class, 'markAllNotificationsRead']);
            Route::patch('/notifications/{id}/read', [DoctorPortalController::class, 'markNotificationRead']);
        });

        // Dashboard Manajemen (Admin, Manajer, Direktur, Keuangan, dll.)
        Route::prefix('dashboard')->middleware('permission:dashboard:view')->group(function () {
            Route::get('/summary', [DashboardApiController::class, 'summary']);

            Route::get('/leaves', [DashboardApiController::class, 'leaves'])
                ->middleware('permission:leave:view');
            Route::post('/leaves/{id}/approve', [DashboardApiController::class, 'approveLeave'])
                ->middleware('permission:leave:approve');
            Route::post('/leaves/{id}/reject', [DashboardApiController::class, 'rejectLeave'])
                ->middleware('permission:leave:approve');
            Route::delete('/leaves/{id}', [DashboardApiController::class, 'destroyLeave'])
                ->middleware('permission:leave:delete');

            Route::get('/leave-reports', [DashboardApiController::class, 'leaveReports'])
                ->middleware('permission:leave:report');

            Route::get('/jasmed', [DashboardApiController::class, 'jasmed'])
                ->middleware('permission:jasmed:view');
            Route::patch('/jasmed/{id}/verify', [DashboardApiController::class, 'verifyJasmed'])
                ->middleware('permission:jasmed:verify');
            Route::patch('/jasmed/{id}/disburse', [DashboardApiController::class, 'disburseJasmed'])
                ->middleware('permission:jasmed:disburse');

            Route::get('/patients', [DashboardApiController::class, 'patients'])
                ->middleware('permission:patient:view');
            Route::get('/visits', [DashboardApiController::class, 'visits'])
                ->middleware('permission:visit:view');

            Route::get('/users', [DashboardApiController::class, 'users'])
                ->middleware('permission:user:view');
            Route::post('/users/{id}/restore', [DashboardApiController::class, 'restoreUser'])
                ->middleware('permission:user:restore');
            Route::delete('/users/{id}', [DashboardApiController::class, 'destroyUser'])
                ->middleware('permission:user:delete');

            Route::get('/roles', [DashboardApiController::class, 'roles'])
                ->middleware('permission:role:view');
            Route::get('/workflows', [DashboardApiController::class, 'workflows'])
                ->middleware('permission:workflow:view');
        });
    });
});
