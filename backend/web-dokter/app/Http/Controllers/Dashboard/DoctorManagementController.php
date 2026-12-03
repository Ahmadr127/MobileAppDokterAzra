<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\Doctor;
use App\Models\DoctorSetting;
use App\Models\AuditLog;

class DoctorManagementController extends Controller
{
    public function index()
    {
        $doctors = Doctor::with('user')->orderBy('full_name')->get();
        $totalDoctors = $doctors->count();
        $activeDoctors = $doctors->where('is_active', true)->count();

        return view('dasbor.dokter.index', compact('doctors', 'totalDoctors', 'activeDoctors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:150',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:6',
            'doctor_code' => 'required|string|max:30|unique:doctors,doctor_code',
            'specialty' => 'required|string|max:100',
        ]);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->full_name,
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $user->assignRole(UserRole::Doctor);

            $doctor = Doctor::create([
                'user_id' => $user->id,
                'doctor_code' => $request->doctor_code,
                'full_name' => $request->full_name,
                'specialty' => $request->specialty,
                'annual_leave_quota' => 12,
                'is_active' => true,
            ]);

            DoctorSetting::create([
                'doctor_id' => $doctor->id,
                'font_scale' => 'normal',
                'hide_jasmed_amount' => false,
                'reminder_lead_minutes' => 30,
                'reminder_sound_enabled' => true,
            ]);

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'DOCTOR_CREATED',
                'target_type' => 'Doctor',
                'target_id' => $doctor->id,
                'new_values' => $doctor->toArray(),
            ]);
        });

        return back()->with('success', "Akun & profil dokter {$request->full_name} berhasil ditambahkan.");
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'full_name' => 'required|string|max:150',
            'specialty' => 'required|string|max:100',
            'is_active' => 'required|boolean',
            'password' => 'nullable|string|min:6',
        ]);

        $doctor = Doctor::with('user')->findOrFail($id);
        $oldValues = $doctor->toArray();

        DB::transaction(function () use ($request, $doctor) {
            $doctor->update([
                'full_name' => $request->full_name,
                'specialty' => $request->specialty,
                'is_active' => (bool) $request->is_active,
            ]);

            if ($doctor->user) {
                $userUpdates = ['name' => $request->full_name];
                if ($request->filled('password')) {
                    $userUpdates['password'] = Hash::make($request->password);
                }
                $doctor->user->update($userUpdates);
            }
        });

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'DOCTOR_UPDATED',
            'target_type' => 'Doctor',
            'target_id' => $doctor->id,
            'old_values' => $oldValues,
            'new_values' => $doctor->fresh()->toArray(),
        ]);

        return back()->with('success', "Data dokter {$doctor->full_name} berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $doctor = Doctor::with('user')->findOrFail($id);
        $oldValues = $doctor->toArray();

        DB::transaction(function () use ($doctor) {
            $user = $doctor->user;
            $doctor->delete();
            if ($user) {
                $user->delete();
            }
        });

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'DOCTOR_DELETED',
            'target_type' => 'Doctor',
            'target_id' => $id,
            'old_values' => $oldValues,
        ]);

        return back()->with('success', 'Akun dan profil dokter berhasil dihapus.');
    }
}
