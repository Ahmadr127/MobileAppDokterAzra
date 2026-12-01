<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    public function showSplash()
    {
        return view('auth.splash');
    }

    public function showOnboarding()
    {
        return view('auth.onboarding');
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->defaultHomeRoute());
        }
        return view('auth.login');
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

        if ($user && Auth::attempt(['id' => $user->id, 'password' => $request->password], true)) {
            if (!in_array($user->role, ['doctor', 'menejer', 'direktur'])) {
                Auth::logout();
                return back()->withErrors(['username' => 'Peran akun tidak dikenali untuk portal ini.'])->withInput();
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
