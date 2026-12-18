<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::with(['roles.permissions', 'doctor'])
            ->where('username', $validated['username'])
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Username atau kata sandi tidak valid.',
            ], 422);
        }

        $isDoctorPortal = $user->hasPermission(PermissionName::PortalDoctor);
        $isDashboard = $user->hasPermission(PermissionName::DashboardView);

        if (!$isDoctorPortal && !$isDashboard) {
            return response()->json([
                'message' => 'Peran akun tidak dikenali untuk portal ini.',
            ], 403);
        }

        $deviceName = $validated['device_name'] ?? 'android-dokter-azra';
        $token = $user->createToken($deviceName)->plainTextToken;

        AuditLog::create([
            'actor_user_id' => $user->id,
            'action' => 'USER_LOGIN_API',
            'target_type' => 'User',
            'target_id' => $user->id,
            'new_values' => ['device' => $deviceName],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles.permissions', 'doctor']);

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Berhasil keluar dari akun.',
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'font_scale' => 'required|in:normal,large,extra_large',
        ]);

        return response()->json([
            'message' => 'Pengaturan tampilan berhasil disimpan.',
            'font_scale' => $validated['font_scale'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(User $user): array
    {
        $doctor = $user->doctor;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => $user->roles->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'display_name' => $r->display_name,
            ])->values(),
            'permissions' => $user->permissionNames(),
            'portal_type' => $user->hasPermission(PermissionName::DashboardView) ? 'dashboard' : 'doctor',
            'font_scale' => 'normal',
            'doctor' => $doctor ? [
                'id' => $doctor->id,
                'doctor_code' => $doctor->doctor_code,
                'full_name' => $doctor->full_name,
                'specialty' => $doctor->specialty,
                'ksm_name' => $doctor->ksm_name,
                'is_ksm_chair' => (bool) $doctor->is_ksm_chair,
                'used_leave_days' => $doctor->usedLeaveDays(),
            ] : null,
        ];
    }
}
