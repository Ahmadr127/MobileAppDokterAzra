<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Http\Resources\DoctorResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->login)
            ->orWhere('username', $request->login)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kredensial tidak valid.',
            ], 401);
        }

        $canDoctor = $user->hasPermission(PermissionName::PortalDoctor);
        $canDashboard = $user->hasPermission(PermissionName::DashboardView);

        if (!$canDoctor && !$canDashboard) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak memiliki akses ke aplikasi DokterAzra.',
            ], 403);
        }

        if ($canDoctor && !$canDashboard && !$user->doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Profil dokter belum terhubung ke akun Anda.',
            ], 403);
        }

        $token = $user->createToken('mobile-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => new UserResource($user),
            'doctor' => $user->doctor ? new DoctorResource($user->doctor) : null,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'user' => new UserResource($user),
            'doctor' => $user->doctor ? new DoctorResource($user->doctor) : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar.',
        ]);
    }
}
