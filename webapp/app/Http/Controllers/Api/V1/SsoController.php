<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SsoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class SsoController extends Controller
{
    public function __construct(
        private readonly SsoService $ssoService,
    ) {
    }

    public function loginViaToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'access_token' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        try {
            $ssoUserData = $this->ssoService->fetchSsoUser($validated['access_token']);
            $result = $this->ssoService->upsertLocalUserFromSnapshot($ssoUserData, fromReconcile: false);
            $user = $result['user'];
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token SSO tidak valid atau gagal diverifikasi.',
            ], 401);
        }

        if ($user->trashed()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator RS Azra.',
            ], 403);
        }

        $isDoctorPortal = $user->hasPermission(PermissionName::PortalDoctor);
        $isDashboard = $user->hasPermission(PermissionName::DashboardView);

        if (!$isDoctorPortal && !$isDashboard) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda sudah terdaftar dari SSO, namun belum memiliki peran akses di DokterAzra. Silakan hubungi Admin RS Azra.',
            ], 403);
        }

        $deviceName = $validated['device_name'] ?? 'android-dokter-azra-sso';
        $token = $user->createToken($deviceName)->plainTextToken;
        $user->load(['roles.permissions', 'doctor']);

        AuditLog::create([
            'actor_user_id' => $user->id,
            'action' => 'USER_LOGIN_SSO_API',
            'target_type' => 'User',
            'target_id' => $user->id,
            'new_values' => ['device' => $deviceName, 'sso_id' => $user->sso_id],
            'ip_address' => $request->ip(),
        ]);

        $formattedUser = $this->formatUser($user);

        return response()->json([
            'status' => 'success',
            'token' => $token,
            'user' => $formattedUser,
            'data' => [
                'user' => $formattedUser,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ],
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
            'sso_id' => $user->sso_id,
            'name' => $user->name,
            'nik' => $user->nik,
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
