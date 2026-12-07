<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\JasmedItem;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\LeaveWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DashboardController extends Controller
{
    public function __construct(
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    public function home(Request $request): JsonResponse
    {
        $user = $request->user();

        $pendingL1 = 0;
        $pendingL2 = 0;
        $approvedLeaves = 0;
        $rejectedLeaves = 0;
        $recentLeaves = [];

        if ($user->hasPermission(PermissionName::LeaveView)) {
            $pendingL1 = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_1_review')->count();
            $pendingL2 = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_2_review')->count();
            $approvedLeaves = LeaveRequest::where('status', 'disetujui')->count();
            $rejectedLeaves = LeaveRequest::where('status', 'ditolak')->count();

            $recentQuery = LeaveRequest::with('doctor')->orderByDesc('submitted_at')->limit(5);
            if ($user->hasRole(UserRole::Manajer) && !$user->hasRole(UserRole::Direktur)) {
                $recentQuery->where('approval_stage', '!=', 'level_2_review');
            } elseif ($user->hasRole(UserRole::Direktur) && !$user->hasRole(UserRole::Manajer)) {
                $recentQuery->where('approval_stage', '!=', 'level_1_review');
            }
            $recentLeaves = $recentQuery->get()->map(fn (LeaveRequest $l) => [
                'id' => $l->id,
                'doctor_name' => $l->doctor->full_name ?? '-',
                'leave_reason_category' => $l->leave_reason_category,
                'start_date' => $l->start_date?->format('Y-m-d'),
                'end_date' => $l->end_date?->format('Y-m-d'),
                'duration_days' => $l->duration_days,
                'status' => $l->status,
                'approval_stage' => $l->approval_stage,
                'level_1_approved_at' => $l->level_1_approved_at?->toIso8601String(),
                'level_2_approved_at' => $l->level_2_approved_at?->toIso8601String(),
            ]);
        }

        return response()->json([
            'success' => true,
            'unread_notifications' => Notification::where('user_id', $user->id)->where('is_read', false)->count(),
            'stats' => [
                'pending_l1' => $pendingL1,
                'pending_l2' => $pendingL2,
                'approved_leaves' => $approvedLeaves,
                'rejected_leaves' => $rejectedLeaves,
                'total_users' => $user->hasPermission(PermissionName::UserView) ? User::count() : null,
                'total_roles' => $user->hasPermission(PermissionName::RoleView) ? Role::count() : null,
                'total_doctors' => $user->hasPermission(PermissionName::DoctorView) ? Doctor::where('is_active', true)->count() : null,
                'total_patients' => $user->hasPermission(PermissionName::PatientView) ? Patient::count() : null,
                'visits_today' => $user->hasPermission(PermissionName::VisitView) ? PatientVisit::whereDate('visit_date', Carbon::today())->count() : null,
                'pending_jasmed' => $user->hasPermission(PermissionName::JasmedView) ? JasmedItem::where('status', 'pending')->count() : null,
            ],
            'recent_leaves' => $recentLeaves,
        ]);
    }
    public function leaves(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'level1Approver',
            'level2Approver',
            'rejector',
            'attachments',
        ])->orderByDesc('submitted_at');

        if ($user->hasRole(UserRole::Manajer) && !$user->hasRole(UserRole::Direktur)) {
            $query->where('approval_stage', '!=', 'level_2_review');
        } elseif ($user->hasRole(UserRole::Direktur) && !$user->hasRole(UserRole::Manajer)) {
            $query->where('approval_stage', '!=', 'level_1_review');
        }

        if ($request->filled('search')) {
            $needle = '%' . mb_strtolower(trim((string) $request->query('search'))) . '%';
            $query->whereHas('doctor', function ($q) use ($needle) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$needle]);
            });
        }

        if (in_array($request->query('status'), ['pending', 'disetujui', 'ditolak'], true)) {
            $query->where('status', $request->query('status'));
        }

        $leaves = $query->get()->map(function (LeaveRequest $item) {
            return [
                'id' => $item->id,
                'doctor_id' => $item->doctor_id,
                'doctor_code' => $item->doctor->doctor_code ?? null,
                'doctor_name' => $item->doctor->full_name ?? '-',
                'doctor_specialty' => $item->doctor->specialty ?? '-',
                'annual_leave_quota' => $item->doctor->annual_leave_quota ?? 0,
                'leave_reason_category' => $item->leave_reason_category,
                'custom_leave_reason' => $item->custom_leave_reason,
                'start_date' => $item->start_date?->format('Y-m-d'),
                'end_date' => $item->end_date?->format('Y-m-d'),
                'duration_days' => $item->duration_days,
                'poli_replacement_doctor_id' => $item->poli_replacement_doctor_id,
                'poli_replacement_doctor_name' => $item->poliReplacementDoctor->full_name ?? '-',
                'igd_visite_replacement_doctor_id' => $item->igd_visite_replacement_doctor_id,
                'igd_visite_replacement_doctor_name' => $item->igdVisiteReplacementDoctor->full_name ?? '-',
                'status' => $item->status,
                'approval_stage' => $item->approval_stage,
                'submitted_at' => $item->submitted_at?->toIso8601String(),
                'level_1_approved_at' => $item->level_1_approved_at?->toIso8601String(),
                'level_1_approver_name' => $item->level1Approver?->name,
                'level_2_approved_at' => $item->level_2_approved_at?->toIso8601String(),
                'level_2_approver_name' => $item->level2Approver?->name,
                'rejected_at' => $item->rejected_at?->toIso8601String(),
                'rejector_name' => $item->rejector?->name,
                'reviewer_note' => $item->reviewer_note,
                'attachment_name' => $item->attachments->first()?->file_name,
            ];
        });

        $doctors = Doctor::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name', 'specialty']);

        return response()->json([
            'success' => true,
            'data' => $leaves,
            'doctors' => $doctors,
            'stats' => [
                'pending_l1' => LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_1_review')->count(),
                'pending_l2' => LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_2_review')->count(),
                'approved' => LeaveRequest::where('status', 'disetujui')->count(),
                'rejected' => LeaveRequest::where('status', 'ditolak')->count(),
            ],
        ]);
    }

    public function approveL1(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);
        $this->leaveWorkflow->approveL1($leave, $request->user());

        return response()->json(['success' => true, 'message' => 'Pengajuan cuti disetujui di Level 1 dan diteruskan ke Direktur.']);
    }

    public function rejectL1(Request $request, int $id): JsonResponse
    {
        $request->validate(['reviewer_note' => 'required|string|min:5']);
        $leave = LeaveRequest::findOrFail($id);
        $this->leaveWorkflow->rejectL1($leave, $request->user(), $request->reviewer_note);

        return response()->json(['success' => true, 'message' => 'Pengajuan cuti ditolak pada Level 1.']);
    }

    public function approveL2(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);
        $this->leaveWorkflow->approveL2($leave, $request->user());

        return response()->json(['success' => true, 'message' => 'Pengajuan cuti disetujui final oleh Direktur.']);
    }

    public function rejectL2(Request $request, int $id): JsonResponse
    {
        $request->validate(['reviewer_note' => 'required|string|min:5']);
        $leave = LeaveRequest::findOrFail($id);
        $this->leaveWorkflow->rejectL2($leave, $request->user(), $request->reviewer_note);

        return response()->json(['success' => true, 'message' => 'Pengajuan cuti ditolak pada Level 2.']);
    }

    public function updateLeave(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'leave_reason_category' => 'required|in:ibadah,liburan,seminar,keluarga,sakit,pendidikan,lainnya',
            'custom_leave_reason' => 'nullable|string',
            'poli_replacement_doctor_id' => 'required|exists:doctors,id',
            'igd_visite_replacement_doctor_id' => 'required|exists:doctors,id',
            'reviewer_note' => 'nullable|string',
        ]);

        $leave = LeaveRequest::findOrFail($id);
        $start = Carbon::parse($request->start_date);
        $end = Carbon::parse($request->end_date);

        $leave->update([
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'duration_days' => $start->diffInDays($end) + 1,
            'leave_reason_category' => $request->leave_reason_category,
            'custom_leave_reason' => $request->custom_leave_reason ?: null,
            'poli_replacement_doctor_id' => $request->poli_replacement_doctor_id,
            'igd_visite_replacement_doctor_id' => $request->igd_visite_replacement_doctor_id,
            'reviewer_note' => $request->reviewer_note ?: null,
        ]);

        return response()->json(['success' => true, 'message' => 'Data pengajuan cuti berhasil diperbarui.']);
    }

    public function destroyLeave(int $id): JsonResponse
    {
        LeaveRequest::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Data pengajuan cuti berhasil dihapus.']);
    }

    // --- JASMED ---
    public function jasmed(Request $request): JsonResponse
    {
        $periodKey = $request->get('period', Carbon::now()->format('Y-m'));
        $query = JasmedItem::with('doctor')->where('period_key', $periodKey)->orderByDesc('service_date');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->get()->map(fn (JasmedItem $i) => [
            'id' => $i->id,
            'doctor_id' => $i->doctor_id,
            'doctor_name' => $i->doctor->full_name ?? '-',
            'service_type' => $i->service_type,
            'patient_label' => $i->patient_label,
            'amount' => (float) $i->amount,
            'service_date' => $i->service_date?->format('Y-m-d'),
            'status' => $i->status,
            'period_key' => $i->period_key,
        ]);

        return response()->json([
            'success' => true,
            'period_key' => $periodKey,
            'data' => $items,
            'doctors' => Doctor::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name']),
            'stats' => [
                'pending' => (float) JasmedItem::where('period_key', $periodKey)->where('status', 'pending')->sum('amount'),
                'verified' => (float) JasmedItem::where('period_key', $periodKey)->where('status', 'terverifikasi')->sum('amount'),
                'disbursed' => (float) JasmedItem::where('period_key', $periodKey)->where('status', 'cair')->sum('amount'),
            ],
        ]);
    }

    public function storeJasmed(Request $request): JsonResponse
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'service_type' => 'required|string|max:150',
            'patient_label' => 'required|string|max:150',
            'amount' => 'required|numeric|min:1000',
            'service_date' => 'required|date',
        ]);

        $date = Carbon::parse($request->service_date);
        JasmedItem::create([
            'doctor_id' => $request->doctor_id,
            'period_key' => $date->format('Y-m'),
            'service_date' => $request->service_date,
            'service_type' => $request->service_type,
            'patient_label' => $request->patient_label,
            'amount' => $request->amount,
            'status' => 'pending',
        ]);

        return response()->json(['success' => true, 'message' => 'Tagihan jasa medis berhasil ditambahkan.'], 201);
    }

    public function updateJasmed(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'service_type' => 'required|string|max:150',
            'patient_label' => 'required|string|max:150',
            'amount' => 'required|numeric|min:1000',
            'service_date' => 'required|date',
            'status' => 'required|in:pending,terverifikasi,cair',
        ]);

        $item = JasmedItem::findOrFail($id);
        $date = Carbon::parse($request->service_date);
        $item->update([
            'doctor_id' => $request->doctor_id,
            'period_key' => $date->format('Y-m'),
            'service_date' => $request->service_date,
            'service_type' => $request->service_type,
            'patient_label' => $request->patient_label,
            'amount' => $request->amount,
            'status' => $request->status,
        ]);

        return response()->json(['success' => true, 'message' => 'Tagihan jasa medis berhasil diperbarui.']);
    }

    public function destroyJasmed(int $id): JsonResponse
    {
        JasmedItem::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Tagihan jasa medis berhasil dihapus.']);
    }

    public function verifyJasmed(int $id): JsonResponse
    {
        $item = JasmedItem::findOrFail($id);
        $item->update(['status' => 'terverifikasi', 'verified_at' => Carbon::now()]);
        return response()->json(['success' => true, 'message' => 'Jasmed berhasil diverifikasi.']);
    }

    public function disburseJasmed(int $id): JsonResponse
    {
        $item = JasmedItem::with('doctor')->findOrFail($id);
        $item->update(['status' => 'cair', 'disbursed_at' => Carbon::now()]);

        if ($item->doctor?->user_id) {
            Notification::create([
                'user_id' => $item->doctor->user_id,
                'category' => 'jasmed',
                'title' => 'Jasa Medis Telah Dicairkan',
                'body' => "Honorarium tindakan {$item->service_type} sebesar Rp " . number_format($item->amount, 0, ',', '.') . ' telah dicairkan.',
                'is_read' => false,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Dana jasmed berhasil dicairkan.']);
    }

    // --- PATIENTS ---
    public function patients(): JsonResponse
    {
        $patients = Patient::orderBy('full_name')->get();
        return response()->json([
            'success' => true,
            'data' => $patients,
            'stats' => [
                'total' => $patients->count(),
                'rawat_inap' => $patients->where('care_type', 'Rawat Inap')->count(),
                'igd_poli' => $patients->whereIn('care_type', ['IGD', 'Rawat Jalan'])->count(),
            ],
        ]);
    }

    public function storePatient(Request $request): JsonResponse
    {
        $request->validate([
            'medical_record_no' => 'required|string|max:30|unique:patients,medical_record_no',
            'full_name' => 'required|string|max:150',
            'age_years' => 'required|integer|min:0|max:150',
            'care_type' => 'required|string|max:50',
            'location_label' => 'required|string|max:100',
            'clinical_note' => 'nullable|string',
        ]);

        Patient::create([
            'medical_record_no' => $request->medical_record_no,
            'full_name' => $request->full_name,
            'age_years' => $request->age_years,
            'care_type' => $request->care_type,
            'location_label' => $request->location_label,
            'clinical_note' => $request->clinical_note ?: '-',
        ]);

        return response()->json(['success' => true, 'message' => 'Data pasien berhasil ditambahkan.'], 201);
    }

    public function updatePatient(Request $request, int $id): JsonResponse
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

        $patient->update([
            'medical_record_no' => $request->medical_record_no,
            'full_name' => $request->full_name,
            'age_years' => $request->age_years,
            'care_type' => $request->care_type,
            'location_label' => $request->location_label,
            'clinical_note' => $request->clinical_note ?: '-',
        ]);

        return response()->json(['success' => true, 'message' => 'Data pasien berhasil diperbarui.']);
    }

    public function destroyPatient(int $id): JsonResponse
    {
        Patient::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Data pasien beserta jadwal terkait berhasil dihapus.']);
    }

    // --- PATIENT VISITS ---
    public function visits(Request $request): JsonResponse
    {
        $query = PatientVisit::with(['doctor', 'patient'])->orderByDesc('visit_date')->orderBy('scheduled_at');
        if ($request->filled('status')) {
            $query->where('visit_status', $request->status);
        }

        $visits = $query->get()->map(fn (PatientVisit $v) => [
            'id' => $v->id,
            'doctor_id' => $v->doctor_id,
            'doctor_name' => $v->doctor->full_name ?? '-',
            'doctor_specialty' => $v->doctor->specialty ?? '-',
            'patient_id' => $v->patient_id,
            'patient_name' => $v->patient->full_name ?? '-',
            'medical_record_no' => $v->patient->medical_record_no ?? '-',
            'location_label' => $v->patient->location_label ?? '-',
            'visit_date' => $v->visit_date?->format('Y-m-d'),
            'scheduled_time' => $v->scheduled_at?->format('H:i') ?? '09:00',
            'visit_status' => $v->visit_status,
        ]);

        return response()->json([
            'success' => true,
            'data' => $visits,
            'patients' => Patient::orderBy('full_name')->get(['id', 'full_name', 'location_label']),
            'doctors' => Doctor::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name', 'specialty']),
            'stats' => [
                'total' => PatientVisit::count(),
                'pending' => PatientVisit::where('visit_status', 'belum_visit')->count(),
                'completed' => PatientVisit::where('visit_status', 'sudah_visit')->count(),
            ],
        ]);
    }

    public function storeVisit(Request $request): JsonResponse
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_id' => 'required|exists:patients,id',
            'visit_date' => 'required|date',
            'scheduled_time' => 'required|date_format:H:i',
        ]);

        PatientVisit::create([
            'doctor_id' => $request->doctor_id,
            'patient_id' => $request->patient_id,
            'visit_date' => $request->visit_date,
            'scheduled_at' => Carbon::parse($request->visit_date . ' ' . $request->scheduled_time),
            'visit_status' => 'belum_visit',
        ]);

        return response()->json(['success' => true, 'message' => 'Jadwal visite pasien berhasil ditambahkan.'], 201);
    }

    public function updateVisit(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'visit_date' => 'required|date',
            'scheduled_time' => 'required|date_format:H:i',
            'visit_status' => 'required|in:belum_visit,sudah_visit',
        ]);

        $visit = PatientVisit::findOrFail($id);
        $visit->update([
            'doctor_id' => $request->doctor_id,
            'visit_date' => $request->visit_date,
            'scheduled_at' => Carbon::parse($request->visit_date . ' ' . $request->scheduled_time),
            'visit_status' => $request->visit_status,
            'visited_at' => $request->visit_status === 'sudah_visit' ? ($visit->visited_at ?? Carbon::now()) : null,
        ]);

        return response()->json(['success' => true, 'message' => 'Jadwal visite pasien berhasil diperbarui.']);
    }

    public function destroyVisit(int $id): JsonResponse
    {
        PatientVisit::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Jadwal visite pasien berhasil dihapus.']);
    }

    // --- DOCTORS ---
    public function doctors(): JsonResponse
    {
        $doctors = Doctor::with('user')->orderBy('full_name')->get()->map(fn (Doctor $d) => [
            'id' => $d->id,
            'doctor_code' => $d->doctor_code,
            'full_name' => $d->full_name,
            'specialty' => $d->specialty,
            'username' => $d->user->username ?? '-',
            'email' => $d->user->email ?? '-',
            'is_active' => (bool) $d->is_active,
        ]);

        return response()->json([
            'success' => true,
            'data' => $doctors,
            'stats' => [
                'total' => Doctor::count(),
                'active' => Doctor::where('is_active', true)->count(),
            ],
        ]);
    }

    public function storeDoctor(Request $request): JsonResponse
    {
        $request->validate([
            'full_name' => 'required|string|max:150',
            'specialty' => 'required|string|max:100',
            'doctor_code' => 'required|string|max:30|unique:doctors,doctor_code',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->full_name,
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);
            $user->assignRole(UserRole::Doctor);

            Doctor::create([
                'user_id' => $user->id,
                'doctor_code' => $request->doctor_code,
                'full_name' => $request->full_name,
                'specialty' => $request->specialty,
                'annual_leave_quota' => 12,
                'is_active' => true,
            ]);
        });

        return response()->json(['success' => true, 'message' => 'Akun dokter baru berhasil didaftarkan.'], 201);
    }

    public function updateDoctor(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'full_name' => 'required|string|max:150',
            'specialty' => 'required|string|max:100',
            'is_active' => 'required|boolean',
            'password' => 'nullable|string|min:6',
        ]);

        $doctor = Doctor::with('user')->findOrFail($id);
        $doctor->update([
            'full_name' => $request->full_name,
            'specialty' => $request->specialty,
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($doctor->user) {
            $userData = ['name' => $request->full_name];
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }
            $doctor->user->update($userData);
        }

        return response()->json(['success' => true, 'message' => 'Data dokter berhasil diperbarui.']);
    }

    public function destroyDoctor(int $id): JsonResponse
    {
        $doctor = Doctor::with('user')->findOrFail($id);
        DB::transaction(function () use ($doctor) {
            if ($doctor->user) {
                $doctor->user->delete();
            } else {
                $doctor->delete();
            }
        });

        return response()->json(['success' => true, 'message' => 'Akun dokter berhasil dihapus.']);
    }

    // --- USERS (ADMIN) ---
    public function users(): JsonResponse
    {
        $users = User::with(['roles', 'doctor'])->orderBy('id')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'email' => $u->email,
            'has_doctor' => $u->doctor !== null,
            'roles' => $u->roles->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'display_name' => $r->display_name,
            ])->values(),
        ]);

        $roles = Role::orderBy('display_name')->get(['id', 'name', 'display_name']);

        return response()->json([
            'success' => true,
            'data' => $users,
            'roles' => $roles,
            'stats' => [
                'total_users' => $users->count(),
                'total_doctors' => $users->where('has_doctor', true)->count(),
            ],
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role_ids' => 'required|array|min:1',
            'role_ids.*' => 'integer|exists:roles,id',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $user->roles()->sync($validated['role_ids']);
        });

        return response()->json(['success' => true, 'message' => 'User baru berhasil dibuat.'], 201);
    }

    public function updateUser(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'username' => 'required|string|max:50|unique:users,username,' . $user->id,
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'role_ids' => 'required|array|min:1',
            'role_ids.*' => 'integer|exists:roles,id',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $data = [
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
            ];
            if (!empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }
            $user->update($data);
            $user->roles()->sync($validated['role_ids']);
            $user->flushRbacCache();
        });

        return response()->json(['success' => true, 'message' => 'Data user berhasil diperbarui.']);
    }

    public function destroyUser(Request $request, int $id): JsonResponse
    {
        if ($request->user()->id === $id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak dapat menghapus akun Anda sendiri.'], 422);
        }
        User::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'User berhasil dihapus.']);
    }

    // --- ROLES (ADMIN) ---
    public function roles(): JsonResponse
    {
        $systemRoles = UserRole::values();
        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get()->map(fn (Role $r) => [
            'id' => $r->id,
            'name' => $r->name,
            'display_name' => $r->display_name,
            'description' => $r->description,
            'is_system' => in_array($r->name, $systemRoles, true),
            'users_count' => $r->users_count,
            'permission_ids' => $r->permissions->pluck('id')->values(),
            'permissions_count' => $r->permissions->count(),
        ]);

        $permissions = Permission::orderBy('group')->orderBy('name')->get(['id', 'name', 'group', 'description']);

        return response()->json([
            'success' => true,
            'data' => $roles,
            'permissions' => $permissions,
            'stats' => [
                'total_roles' => $roles->count(),
                'total_permissions' => $permissions->count(),
            ],
        ]);
    }

    public function storeRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:60|alpha_dash|unique:roles,name',
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        DB::transaction(function () use ($validated) {
            $role = Role::create([
                'name' => strtolower($validated['name']),
                'display_name' => $validated['display_name'],
                'description' => $validated['description'] ?? null,
            ]);
            $role->permissions()->sync($validated['permission_ids'] ?? []);
        });

        return response()->json(['success' => true, 'message' => 'Role baru berhasil dibuat.'], 201);
    }

    public function updateRole(Request $request, int $id): JsonResponse
    {
        $role = Role::findOrFail($id);
        $validated = $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        DB::transaction(function () use ($role, $validated) {
            $role->update([
                'display_name' => $validated['display_name'],
                'description' => $validated['description'] ?? null,
            ]);
            $role->permissions()->sync($validated['permission_ids'] ?? []);
        });

        return response()->json(['success' => true, 'message' => 'Role & hak akses berhasil diperbarui.']);
    }

    public function destroyRole(int $id): JsonResponse
    {
        $role = Role::findOrFail($id);
        if (in_array($role->name, UserRole::values(), true)) {
            return response()->json(['success' => false, 'message' => 'Role sistem bawaan tidak boleh dihapus.'], 422);
        }
        $role->delete();

        return response()->json(['success' => true, 'message' => 'Role berhasil dihapus.']);
    }

    public function notifications(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $items = Notification::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'user_id' => $n->user_id,
                'category' => $n->category,
                'title' => $n->title,
                'body' => $n->body,
                'is_read' => (bool) $n->is_read,
                'created_at' => $n->created_at?->toIso8601String(),
            ]);

        $unreadCount = Notification::where('user_id', $userId)->where('is_read', false)->count();

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
            'data' => $items,
        ]);
    }

    public function markNotificationAsRead(Request $request, int $id): JsonResponse
    {
        Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai dibaca.',
        ]);
    }

    public function markAllNotificationsAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai dibaca.',
        ]);
    }
}
