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
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $query = PatientVisit::with(['doctor', 'patient'])
            ->orderByDesc('visit_date')
            ->orderBy('scheduled_at');

        if ($request->filled('status')) {
            $query->where('visit_status', $request->status);
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereHas('patient', fn ($pq) => $pq->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]))
                    ->orWhereHas('doctor', fn ($dq) => $dq->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]));
            });
        }

        $visits = $query->get();
        $doctors = Doctor::where('is_active', true)->orderBy('full_name')->get();
        $oldVisitPatient = old('patient_id') ? Patient::find((int) old('patient_id'), ['id', 'full_name', 'location_label']) : null;
        $oldVisitDoctor = old('doctor_id') ? Doctor::where('is_active', true)->find((int) old('doctor_id'), ['id', 'full_name', 'specialty']) : null;
        $oldVisitPatientLabel = $oldVisitPatient ? "{$oldVisitPatient->full_name} ({$oldVisitPatient->location_label})" : '';
        $oldVisitDoctorLabel = $oldVisitDoctor ? $oldVisitDoctor->full_name : '';

        $totalCount = PatientVisit::count();
        $pendingVisitCount = PatientVisit::where('visit_status', 'belum_visit')->count();
        $completedVisitCount = PatientVisit::where('visit_status', 'sudah_visit')->count();

        return view('dasbor.jadwal-pasien.index', compact(
            'visits',
            'doctors',
            'oldVisitPatientLabel',
            'oldVisitDoctorLabel',
            'search',
            'totalCount',
            'pendingVisitCount',
            'completedVisitCount'
        ));
    }

    public function searchPatients(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $perPage = min(max((int) $request->query('per_page', 15), 5), 30);

        $query = Patient::query()->orderBy('full_name');
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(location_label) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(medical_record_no) LIKE ?', ["%{$escaped}%"]);
            });
        }

        $paginator = $query->paginate($perPage, ['id', 'full_name', 'location_label', 'medical_record_no']);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Patient $p) => [
                'id' => $p->id,
                'label' => "{$p->full_name} ({$p->location_label})",
                'sublabel' => $p->medical_record_no,
            ])->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function searchDoctors(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $perPage = min(max((int) $request->query('per_page', 15), 5), 30);

        $query = Doctor::query()->where('is_active', true)->orderBy('full_name');
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(specialty) LIKE ?', ["%{$escaped}%"]);
            });
        }

        $paginator = $query->paginate($perPage, ['id', 'full_name', 'specialty']);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Doctor $d) => [
                'id' => $d->id,
                'label' => $d->full_name,
                'sublabel' => $d->specialty,
            ])->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_id' => 'required|exists:patients,id',
            'visit_date' => 'required|date|after_or_equal:today',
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

    public function patientsIndex(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $query = Patient::orderBy('full_name');
        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]);
        }

        $patients = $query->get();
        $totalPatients = Patient::count();
        $inpatientCount = Patient::where('care_type', 'Rawat Inap')->count();
        $outpatientCount = Patient::whereIn('care_type', ['IGD', 'Rawat Jalan'])->count();

        return view('dasbor.pasien.index', compact(
            'patients',
            'search',
            'totalPatients',
            'inpatientCount',
            'outpatientCount'
        ));
    }

    public function storePatient(Request $request)
    {
        $request->validate([
            'medical_record_no' => 'required|string|max:30|unique:patients,medical_record_no',
            'full_name' => 'required|string|max:150',
            'age_years' => 'required|integer|min:0|max:150',
            'care_type' => 'required|string|max:50',
            'location_label' => 'required|string|max:100',
            'clinical_note' => 'nullable|string',
        ]);

        $patient = Patient::create([
            'medical_record_no' => $request->medical_record_no,
            'full_name' => $request->full_name,
            'age_years' => $request->age_years,
            'care_type' => $request->care_type,
            'location_label' => $request->location_label,
            'clinical_note' => $request->clinical_note ?? '-',
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'PATIENT_CREATED',
            'target_type' => 'Patient',
            'target_id' => $patient->id,
            'new_values' => $patient->toArray(),
        ]);

        return back()->with('success', "Data pasien {$patient->full_name} berhasil ditambahkan.");
    }

    public function updatePatient(Request $request, $id)
    {
        $patient = Patient::findOrFail($id);

        $request->validate([
            'medical_record_no' => 'required|string|max:30|unique:patients,medical_record_no,' . $patient->id,
            'full_name' => 'required|string|max:150',
            'age_years' => 'required|integer|min:0|max:150',
            'care_type' => 'required|string|max:50',
            'location_label' => 'required|string|max:100',
            'clinical_note' => 'nullable|string',
        ]);

        $oldValues = $patient->toArray();

        $patient->update([
            'medical_record_no' => $request->medical_record_no,
            'full_name' => $request->full_name,
            'age_years' => $request->age_years,
            'care_type' => $request->care_type,
            'location_label' => $request->location_label,
            'clinical_note' => $request->clinical_note ?: '-',
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'PATIENT_UPDATED',
            'target_type' => 'Patient',
            'target_id' => $patient->id,
            'old_values' => $oldValues,
            'new_values' => $patient->fresh()->toArray(),
        ]);

        return back()->with('success', "Data pasien {$patient->full_name} berhasil diperbarui.");
    }

    public function destroyPatient($id)
    {
        $patient = Patient::findOrFail($id);
        $oldValues = $patient->toArray();
        $patient->delete();

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'PATIENT_DELETED',
            'target_type' => 'Patient',
            'target_id' => $id,
            'old_values' => $oldValues,
        ]);

        return back()->with('success', 'Data pasien beserta jadwal terkait berhasil dihapus.');
    }
}
