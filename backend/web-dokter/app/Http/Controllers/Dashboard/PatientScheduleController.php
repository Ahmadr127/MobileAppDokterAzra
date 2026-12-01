<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PatientVisit;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\AuditLog;
use Carbon\Carbon;

class PatientScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = PatientVisit::with(['doctor', 'patient'])
            ->orderByDesc('visit_date')
            ->orderBy('scheduled_at');

        if ($request->filled('status')) {
            $query->where('visit_status', $request->status);
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        $visits = $query->get();
        $doctors = Doctor::where('is_active', true)->orderBy('full_name')->get();
        $patients = Patient::orderBy('full_name')->get();

        $totalCount = PatientVisit::count();
        $pendingVisitCount = PatientVisit::where('visit_status', 'belum_visit')->count();
        $completedVisitCount = PatientVisit::where('visit_status', 'sudah_visit')->count();

        return view('dasbor.jadwal-pasien.index', compact(
            'visits',
            'doctors',
            'patients',
            'totalCount',
            'pendingVisitCount',
            'completedVisitCount'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_id' => 'required|exists:patients,id',
            'visit_date' => 'required|date',
            'scheduled_time' => 'required|date_format:H:i',
        ]);

        $scheduledAt = Carbon::parse($request->visit_date . ' ' . $request->scheduled_time);

        $visit = PatientVisit::create([
            'doctor_id' => $request->doctor_id,
            'patient_id' => $request->patient_id,
            'visit_date' => $request->visit_date,
            'scheduled_at' => $scheduledAt,
            'visit_status' => 'belum_visit',
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'PATIENT_VISIT_SCHEDULED',
            'target_type' => 'PatientVisit',
            'target_id' => $visit->id,
            'new_values' => $visit->toArray(),
        ]);

        return back()->with('success', 'Jadwal visite pasien baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'visit_date' => 'required|date',
            'scheduled_time' => 'required|date_format:H:i',
            'visit_status' => 'required|in:belum_visit,sudah_visit',
        ]);

        $visit = PatientVisit::findOrFail($id);
        $oldValues = $visit->toArray();

        $scheduledAt = Carbon::parse($request->visit_date . ' ' . $request->scheduled_time);
        $visitedAt = $request->visit_status === 'sudah_visit'
            ? ($visit->visited_at ?? Carbon::now())
            : null;

        $visit->update([
            'doctor_id' => $request->doctor_id,
            'visit_date' => $request->visit_date,
            'scheduled_at' => $scheduledAt,
            'visit_status' => $request->visit_status,
            'visited_at' => $visitedAt,
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'PATIENT_VISIT_UPDATED',
            'target_type' => 'PatientVisit',
            'target_id' => $visit->id,
            'old_values' => $oldValues,
            'new_values' => $visit->fresh()->toArray(),
        ]);

        return back()->with('success', 'Jadwal visite pasien berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $visit = PatientVisit::findOrFail($id);
        $oldValues = $visit->toArray();
        $visit->delete();

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'PATIENT_VISIT_DELETED',
            'target_type' => 'PatientVisit',
            'target_id' => $id,
            'old_values' => $oldValues,
        ]);

        return back()->with('success', 'Jadwal visite pasien berhasil dihapus.');
    }
}
