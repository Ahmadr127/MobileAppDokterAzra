<?php

namespace App\Http\Controllers\Web;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showSplash()
    {
        return view('autentikasi.pembuka');
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->defaultHomeRoute());
        }
        return view('autentikasi.masuk');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required_without:login|string',
            'login' => 'required_without:username|string',
            'password' => 'required|string',
        ]);

        $username = $request->input('username') ?? $request->input('login');
        $user = User::where('username', $username)->first();

        if ($user && Auth::attempt(['id' => $user->id, 'password' => $request->password], $request->boolean('remember'))) {
            $canDoctor = $user->hasPermission(PermissionName::PortalDoctor);
            $canDashboard = $user->hasPermission(PermissionName::DashboardView);

            if (!$canDoctor && !$canDashboard) {
                Auth::logout();
                return back()->withErrors(['username' => 'Akun Anda belum memiliki izin akses portal dokter atau dashboard.'])->withInput();
            }

            $request->session()->regenerate();
            return redirect()->route($user->defaultHomeRoute());
        }

        return back()->withErrors(['username' => 'Username atau kata sandi tidak sesuai.'])->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
