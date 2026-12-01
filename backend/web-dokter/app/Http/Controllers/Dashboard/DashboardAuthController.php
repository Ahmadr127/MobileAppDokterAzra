<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class DashboardAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && !Auth::user()->isDoctor()) {
            return redirect()->route(Auth::user()->defaultDashboardRoute());
        }
        return view('dasbor.autentikasi.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = $request->input('login');
        $user = User::where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if ($user && Auth::attempt(['id' => $user->id, 'password' => $request->password], true)) {
            $request->session()->regenerate();
            if ($user->isDoctor()) {
                Auth::logout();
                return back()->withErrors(['login' => 'Akun dokter diarahkan ke portal Web Dokter atau Aplikasi Mobile.']);
            }
            return redirect()->route($user->defaultDashboardRoute());
        }

        return back()->withErrors(['login' => 'Username/Email atau kata sandi tidak sesuai.'])->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('dashboard.login');
    }
}
