<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Doctor;
use App\Models\DoctorSetting;

class AccountController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $doctor = $user->doctor ?? Doctor::first();
        $settings = $doctor->settings ?? DoctorSetting::firstOrCreate(['doctor_id' => $doctor->id]);

        return view('account.index', compact('doctor', 'settings', 'user'));
    }

    public function update(Request $request)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        $request->validate([
            'font_scale' => 'required|in:normal,large,extra_large',
            'reminder_lead_minutes' => 'required|in:15,30,45,60',
        ]);

        DoctorSetting::updateOrCreate(
            ['doctor_id' => $doctor->id],
            [
                'font_scale' => $request->font_scale,
                'reminder_lead_minutes' => (int) $request->reminder_lead_minutes,
                'reminder_sound_enabled' => $request->has('reminder_sound_enabled'),
                'hide_jasmed_amount' => $request->has('hide_jasmed_amount'),
            ]
        );

        session(['hide_jasmed' => $request->has('hide_jasmed_amount')]);

        return back()->with('success', 'Profil dan pengaturan akun berhasil diperbarui.');
    }
}
