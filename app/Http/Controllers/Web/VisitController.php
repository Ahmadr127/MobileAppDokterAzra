<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Doctor;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\PatientVisit;
use Carbon\Carbon;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        $doctor = Auth::user()->requireDoctor();
        $query = PatientVisit::with('patient')
            ->where('doctor_id', $doctor->id)
            ->orderBy('scheduled_at');

        if ($request->filled('status')) {
            $query->where('visit_status', $request->status);
        }

        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);
        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $pattern = "%{$escaped}%";
            $patientIds = Patient::query()
                ->where('full_name', 'ilike', $pattern)
                ->orWhere('medical_record_no', 'ilike', $pattern)
                ->pluck('id');

            $query->whereIn('patient_id', $patientIds);
        }

        $visits = $query->paginate(15)->withQueryString();
        $allDoctorVisits = PatientVisit::where('doctor_id', $doctor->id)->get(['visit_status']);
        $filterCounts = [
            'all' => $allDoctorVisits->count(),
            'belum_visit' => $allDoctorVisits->where('visit_status', 'belum_visit')->count(),
            'sudah_visit' => $allDoctorVisits->where('visit_status', 'sudah_visit')->count(),
        ];

        return view('dokter.pasien.index', compact('visits', 'doctor', 'filterCounts'));
    }

    public function complete($visitId)
    {
        $doctor = Auth::user()->requireDoctor();

        // Concurrency Control: DB::transaction + lockForUpdate
        DB::transaction(function () use ($visitId, $doctor) {
            $visit = PatientVisit::where('id', $visitId)
                ->where('doctor_id', $doctor->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($visit->visit_status === 'belum_visit') {
                $visit->update([
                    'visit_status' => 'sudah_visit',
                    'visited_at' => Carbon::now(),
                ]);

                // Record Notification
                Notification::create([
                    'user_id' => $doctor->user_id,
                    'category' => 'visit',
                    'title' => 'Visite Pasien Selesai',
                    'body' => "Pemeriksaan untuk pasien {$visit->patient->full_name} telah selesai ditandai.",
                    'is_read' => false,
                ]);
            }
        });

        return back()->with('success', 'Jadwal visite pasien berhasil ditandai selesai.');
    }
}
