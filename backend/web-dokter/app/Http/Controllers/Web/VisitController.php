<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\Notification;
use Carbon\Carbon;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        $query = PatientVisit::with('patient')
            ->where('doctor_id', $doctor->id)
            ->orderBy('scheduled_at');

        if ($request->filled('status')) {
            $query->where('visit_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('full_name', 'ilike', "%{$search}%")
                  ->orWhere('medical_record_no', 'ilike', "%{$search}%");
            });
        }

        $visits = $query->get();
        return view('patients.index', compact('visits', 'doctor'));
    }

    public function complete($visitId)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();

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
                    'doctor_id' => $doctor->id,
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
