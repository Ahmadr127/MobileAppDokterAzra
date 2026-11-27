<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApiDoctorController;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [ApiDoctorController::class, 'login']);

    Route::get('/visits', [ApiDoctorController::class, 'visits']);
    Route::patch('/visits/{visit}/complete', [ApiDoctorController::class, 'completeVisit']);

    Route::get('/jasmed', [ApiDoctorController::class, 'jasmed']);
    Route::get('/leaves', [ApiDoctorController::class, 'leaves']);
    Route::get('/announcements', [ApiDoctorController::class, 'announcements']);
});
