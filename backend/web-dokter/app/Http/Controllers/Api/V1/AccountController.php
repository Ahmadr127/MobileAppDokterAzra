<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $fontScale = Cache::get("doctor_font_scale_{$doctor->id}", 'normal');

        return response()->json([
            'success' => true,
            'data' => [
                'font_scale' => $fontScale,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $validated = $request->validate([
            'font_scale' => 'required|in:normal,large,extra_large',
        ]);

        Cache::forever("doctor_font_scale_{$doctor->id}", $validated['font_scale']);

        return response()->json([
            'success' => true,
            'message' => 'Profil dan pengaturan akun berhasil diperbarui.',
            'data' => [
                'font_scale' => $validated['font_scale'],
            ],
        ]);
    }
}
