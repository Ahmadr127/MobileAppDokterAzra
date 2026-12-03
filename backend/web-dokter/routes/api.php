<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\JasmedController;
use App\Http\Controllers\Api\V1\LeaveController;
use App\Http\Controllers\Api\V1\VisitController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware(['auth:sanctum', 'permission:portal.doctor'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
        Route::patch('/visits/{visit}/complete', [VisitController::class, 'complete'])->name('visits.complete');

        Route::get('/jasmed', [JasmedController::class, 'index'])->name('jasmed.index');

        Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves', [LeaveController::class, 'store'])
            ->middleware('permission:leaves.create')
            ->name('leaves.store');
    });
});
