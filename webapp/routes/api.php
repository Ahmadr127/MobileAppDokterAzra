<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\DoctorPortalController;
use App\Http\Controllers\Api\V1\SsoController;
use Illuminate\Support\Facades\Route;

// Alias sesuai kontrak Panduan Integrasi Main SSO
Route::post('/sso-login', [SsoController::class, 'loginViaToken'])->middleware('throttle:10,1');

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/auth/sso-login', [SsoController::class, 'loginViaToken'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::patch('/account/settings', [AuthController::class, 'updateSettings']);
        Route::post('/device-tokens', [DeviceTokenController::class, 'store']);
        Route::delete('/device-tokens', [DeviceTokenController::class, 'destroy']);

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

            Route::get('/notifications', [DashboardApiController::class, 'notifications']);
            Route::patch('/notifications/read-all', [DashboardApiController::class, 'markAllNotificationsRead']);
            Route::patch('/notifications/{id}/read', [DashboardApiController::class, 'markNotificationRead']);

            Route::get('/leaves', [DashboardApiController::class, 'leaves'])
                ->middleware('permission:leave:view');
            Route::get('/leaves/{id}', [DashboardApiController::class, 'showLeave'])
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
            Route::post('/jasmed', [DashboardApiController::class, 'storeJasmed'])
                ->middleware('permission:jasmed:create');
            Route::patch('/jasmed/{id}/verify', [DashboardApiController::class, 'verifyJasmed'])
                ->middleware('permission:jasmed:verify');
            Route::patch('/jasmed/{id}/disburse', [DashboardApiController::class, 'disburseJasmed'])
                ->middleware('permission:jasmed:disburse');
            Route::delete('/jasmed/{id}', [DashboardApiController::class, 'destroyJasmed'])
                ->middleware('permission:jasmed:delete');

            Route::get('/options/doctors', [DashboardApiController::class, 'searchDoctors']);
            Route::get('/options/patients', [DashboardApiController::class, 'searchPatients']);

            Route::get('/patients', [DashboardApiController::class, 'patients'])
                ->middleware('permission:patient:view');
            Route::post('/patients', [DashboardApiController::class, 'storePatient'])
                ->middleware('permission:patient:create');
            Route::put('/patients/{id}', [DashboardApiController::class, 'updatePatient'])
                ->middleware('permission:patient:edit');
            Route::delete('/patients/{id}', [DashboardApiController::class, 'destroyPatient'])
                ->middleware('permission:patient:delete');

            Route::get('/visits', [DashboardApiController::class, 'visits'])
                ->middleware('permission:visit:view');
            Route::post('/visits', [DashboardApiController::class, 'storeVisit'])
                ->middleware('permission:visit:create');
            Route::patch('/visits/{id}/status', [DashboardApiController::class, 'updateVisitStatus'])
                ->middleware('permission:visit:edit');
            Route::delete('/visits/{id}', [DashboardApiController::class, 'destroyVisit'])
                ->middleware('permission:visit:delete');

            Route::get('/users', [DashboardApiController::class, 'users'])
                ->middleware('permission:user:view');
            Route::post('/users', [DashboardApiController::class, 'storeUser'])
                ->middleware('permission:user:create');
            Route::put('/users/{id}', [DashboardApiController::class, 'updateUser'])
                ->middleware('permission:user:edit');
            Route::post('/users/{id}/restore', [DashboardApiController::class, 'restoreUser'])
                ->middleware('permission:user:restore');
            Route::delete('/users/{id}', [DashboardApiController::class, 'destroyUser'])
                ->middleware('permission:user:delete');

            Route::get('/permissions', [DashboardApiController::class, 'permissions'])
                ->middleware('permission:role:view');
            Route::get('/roles', [DashboardApiController::class, 'roles'])
                ->middleware('permission:role:view');
            Route::post('/roles', [DashboardApiController::class, 'storeRole'])
                ->middleware('permission:role:create');
            Route::put('/roles/{id}', [DashboardApiController::class, 'updateRole'])
                ->middleware('permission:role:edit');
            Route::delete('/roles/{id}', [DashboardApiController::class, 'destroyRole'])
                ->middleware('permission:role:delete');

            Route::get('/workflows', [DashboardApiController::class, 'workflows'])
                ->middleware('permission:workflow:view');
            Route::post('/workflows', [DashboardApiController::class, 'storeWorkflow'])
                ->middleware('permission:workflow:create');
            Route::put('/workflows/{id}', [DashboardApiController::class, 'updateWorkflow'])
                ->middleware('permission:workflow:edit');
            Route::delete('/workflows/{id}', [DashboardApiController::class, 'destroyWorkflow'])
                ->middleware('permission:workflow:delete');

            Route::get('/audit-logs', [DashboardApiController::class, 'auditLogs'])
                ->middleware('permission:audit_log:view');
        });
    });
});
