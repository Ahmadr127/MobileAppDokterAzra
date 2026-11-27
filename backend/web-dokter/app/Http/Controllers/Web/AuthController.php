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
        if (Auth::check() && Auth::user()->isDoctor()) {
            return redirect()->route('home');
        }
        return view('auth.login');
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
            if (!$user->isDoctor()) {
                Auth::logout();
                return back()->withErrors(['login' => 'Akun ini bukan akun dokter. Silakan gunakan portal dashboard.']);
            }
            return redirect()->route('home');
        }

        return back()->withErrors(['login' => 'NIP/Surel atau kata sandi tidak sesuai.'])->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
