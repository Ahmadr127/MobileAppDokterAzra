<?php

namespace App\Http\Controllers\Web;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class SsoAuthController extends Controller
{
    public function __construct(
        private readonly SsoService $ssoService,
    ) {
    }

    public function redirect(Request $request)
    {
        if (!$this->ssoService->isBrowserSsoEnabled()) {
            return redirect()->route('login')
                ->withErrors(['username' => 'Login SSO belum dikonfigurasi oleh Administrator.']);
        }

        $state = Str::random(40);
        $request->session()->put('sso_state', $state);

        return redirect()->away($this->ssoService->buildAuthorizeUrl($state));
    }

    public function callback(Request $request)
    {
        $expectedState = $request->session()->pull('sso_state');
        abort_unless(
            is_string($expectedState) && $expectedState !== '' && hash_equals($expectedState, (string) $request->query('state', '')),
            419,
            'Sesi state SSO tidak valid atau sudah kedaluwarsa.'
        );

        if ($request->filled('error')) {
            return redirect()->route('login')
                ->withErrors(['username' => 'Login SSO dibatalkan atau ditolak oleh server SSO.']);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('login')
                ->withErrors(['username' => 'Kode otorisasi SSO tidak ditemukan.']);
        }

        try {
            $tokenPayload = $this->ssoService->exchangeAuthorizationCode($code);
            $ssoUser = $this->ssoService->fetchSsoUser((string) $tokenPayload['access_token']);
            $result = $this->ssoService->upsertLocalUserFromSnapshot($ssoUser, fromReconcile: false);
            $user = $result['user'];
        } catch (Throwable $e) {
            return redirect()->route('login')
                ->withErrors(['username' => 'Gagal memproses autentikasi SSO. Silakan coba lagi.']);
        }

        if ($user->trashed()) {
            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator RS Azra.']);
        }

        $canDoctor = $user->hasPermission(PermissionName::PortalDoctor);
        $canDashboard = $user->hasPermission(PermissionName::DashboardView);

        if (!$canDoctor && !$canDashboard) {
            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda sudah terdaftar dari SSO, namun belum memiliki peran akses di DokterAzra. Silakan hubungi Admin RS Azra.']);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        AuditLog::create([
            'actor_user_id' => $user->id,
            'action' => 'USER_LOGIN_SSO_WEB',
            'target_type' => 'User',
            'target_id' => $user->id,
            'new_values' => ['sso_id' => $user->sso_id],
            'ip_address' => $request->ip(),
        ]);

        return redirect()->intended(route($user->defaultHomeRoute()));
    }
}
