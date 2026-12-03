<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DoctorSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $settings = $doctor->settings ?? DoctorSetting::firstOrCreate(['doctor_id' => $doctor->id]);

        return response()->json([
            'success' => true,
            'data' => [
                'font_scale' => $settings->font_scale ?? 'normal',
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $validated = $request->validate([
            'font_scale' => 'required|in:normal,large,extra_large',
        ]);

        $settings = DoctorSetting::updateOrCreate(
            ['doctor_id' => $doctor->id],
            ['font_scale' => $validated['font_scale']]
        );

        return response()->json([
            'success' => true,
            'message' => 'Profil dan pengaturan akun berhasil diperbarui.',
            'data' => [
                'font_scale' => $settings->font_scale,
            ],
        ]);
    }
}
