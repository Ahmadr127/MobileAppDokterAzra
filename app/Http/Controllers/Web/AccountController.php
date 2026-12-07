<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $doctor = $user->requireDoctor();
        $fontScale = session('font_scale', $request->cookie('font_scale', 'normal'));
        $settings = (object) ['font_scale' => $fontScale];

        return view('dokter.akun.index', compact('doctor', 'settings', 'user'));
    }

    public function update(Request $request)
    {
        $request->user()->requireDoctor();
        $validated = $request->validate([
            'font_scale' => 'required|in:normal,large,extra_large',
        ]);

        session(['font_scale' => $validated['font_scale']]);

        return back()
            ->withCookie(cookie('font_scale', $validated['font_scale'], 60 * 24 * 365))
            ->with('success', 'Profil dan pengaturan akun berhasil diperbarui.');
    }
}
