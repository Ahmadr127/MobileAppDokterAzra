<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\JasmedItem;
use App\Models\LeaveRequest;
use App\Models\HospitalAnnouncement;
use App\Models\Notification;
use Carbon\Carbon;

class ApiDoctorController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->login)
            ->orWhere('username', $request->login)
            ->first();

        if ($user && Auth::attempt(['id' => $user->id, 'password' => $request->password])) {
            $token = $user->createToken('mobile-token')->plainTextToken ?? 'demo-token-' . $user->id;
            return response()->json([
                'success' => true,
                'token' => $token,
                'user' => $user,
                'doctor' => $user->doctor,
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Kredensial tidak valid.'], 401);
    }

    public function visits(Request $request)
    {
        $doctor = Doctor::first();
        $visits = PatientVisit::with('patient')
            ->where('doctor_id', $doctor->id)
            ->whereDate('visit_date', Carbon::today())
            ->orderBy('scheduled_at')
            ->get();

        return response()->json(['success' => true, 'data' => $visits]);
    }

    public function completeVisit($id)
    {
        $doctor = Doctor::first();
        DB::transaction(function () use ($id, $doctor) {
            $visit = PatientVisit::where('id', $id)
                ->where('doctor_id', $doctor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $visit->update([
                'visit_status' => 'sudah_visit',
                'visited_at' => Carbon::now(),
            ]);
        });

        return response()->json(['success' => true, 'message' => 'Visit selesai.']);
    }

    public function jasmed(Request $request)
    {
        $doctor = Doctor::first();
        $period = $request->input('period', Carbon::now()->format('Y-m'));
        $items = JasmedItem::where('doctor_id', $doctor->id)
            ->where('period_key', $period)
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function leaves()
    {
        $doctor = Doctor::first();
        $leaves = LeaveRequest::with(['poliReplacementDoctor', 'igdVisiteReplacementDoctor'])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['success' => true, 'data' => $leaves]);
    }

    public function announcements()
    {
        $announcements = HospitalAnnouncement::orderByDesc('published_at')->get();
        return response()->json(['success' => true, 'data' => $announcements]);
    }
}
