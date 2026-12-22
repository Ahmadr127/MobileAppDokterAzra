<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLeaveRequest;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\JasmedItem;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DashboardApiController extends Controller
{
    public function __construct(
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = [];

        if ($user->hasPermission(PermissionName::LeaveView)) {
            $visibleLeaves = LeaveRequest::with(['doctor', 'approvals.role', 'approvals.actor'])
                ->visibleForDashboardUser($user)
                ->orderByDesc('submitted_at')
                ->get();

            $actionableCount = $user->canApproveLeaves()
                ? $visibleLeaves->filter(fn (LeaveRequest $l) => Gate::forUser($user)->allows('approve', $l))->count()
                : 0;

            $data['leaves'] = [
                'actionable' => $actionableCount,
                'pending' => $visibleLeaves->where('status', 'pending')->count(),
                'approved' => $visibleLeaves->where('status', 'disetujui')->count(),
                'rejected' => $visibleLeaves->where('status', 'ditolak')->count(),
                'cancelled' => $visibleLeaves->where('status', 'dibatalkan')->count(),
            ];

            if (!$user->isAdmin()) {
                $data['recent_leaves'] = $visibleLeaves->take(5)
                    ->map(fn (LeaveRequest $l) => $this->formatDashboardLeave($l, $user))
                    ->values();
            }
        }

        if ($user->hasPermission(PermissionName::JasmedView)) {
            $data['jasmed'] = [
                'total_items' => JasmedItem::count(),
                'pending_count' => JasmedItem::where('status', 'pending')->count(),
                'pending_amount' => (float) JasmedItem::where('status', 'pending')->sum('amount'),
                'verified_amount' => (float) JasmedItem::where('status', 'terverifikasi')->sum('amount'),
                'disbursed_amount' => (float) JasmedItem::where('status', 'cair')->sum('amount'),
            ];
        }

        if ($user->hasPermission(PermissionName::PatientView)) {
            $data['patients_count'] = Patient::count();
        }
        if ($user->hasPermission(PermissionName::VisitView)) {
            $data['visits_pending_count'] = PatientVisit::where('visit_status', 'belum_visit')->count();
            $data['visits_today_count'] = PatientVisit::whereDate('visit_date', Carbon::today()->toDateString())->count();
        }
        if ($user->hasPermission(PermissionName::UserView)) {
            $data['users_count'] = User::count();
            $data['doctors_count'] = Doctor::where('is_active', true)->count();
        }
        if ($user->hasPermission(PermissionName::RoleView)) {
            $data['roles_count'] = Role::count();
        }
        if ($user->hasPermission(PermissionName::WorkflowView)) {
            $data['workflows_count'] = ApprovalWorkflow::count();
        }

        $data['unread_notifications'] = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json($data);
    }

    public function leaves(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));
        $ksm = trim((string) $request->query('ksm', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $ksmOptions = Doctor::query()
            ->whereNotNull('ksm_name')
            ->where('ksm_name', '!=', '')
            ->distinct()
            ->orderBy('ksm_name')
            ->pluck('ksm_name')
            ->values();

        $all = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'approvals.role',
            'approvals.actor',
        ])
            ->visibleForDashboardUser($user)
            ->orderByDesc('submitted_at')
            ->get();

        $effectiveStatus = function (LeaveRequest $l): string {
            if ($l->status !== 'pending') {
                return (string) $l->status;
            }
            $hasPendingNonDirektur = $l->approvals->contains(
                fn (LeaveRequestApproval $a) => $a->status === LeaveRequestApproval::STATUS_PENDING
                    && mb_strtolower((string) ($a->role?->name ?? $a->step_name)) !== 'direktur'
            );
            if ($hasPendingNonDirektur) {
                return 'pending';
            }
            return $l->approvals->contains('status', LeaveRequestApproval::STATUS_APPROVED) ? 'disetujui' : 'pending';
        };

        $actionableCount = $user->canApproveLeaves()
            ? $all->filter(fn (LeaveRequest $l) => Gate::forUser($user)->allows('approve', $l))->count()
            : 0;

        $counts = [
            'all' => $all->count(),
            'actionable' => $actionableCount,
            'pending' => $all->filter(fn (LeaveRequest $l) => $effectiveStatus($l) === 'pending')->count(),
            'disetujui' => $all->filter(fn (LeaveRequest $l) => $effectiveStatus($l) === 'disetujui')->count(),
            'ditolak' => $all->where('status', 'ditolak')->count(),
            'dibatalkan' => $all->where('status', 'dibatalkan')->count(),
        ];

        $filtered = $all->when(
            in_array($status, ['pending', 'disetujui', 'ditolak', 'dibatalkan'], true),
            fn ($c) => $c->filter(fn (LeaveRequest $l) => $effectiveStatus($l) === $status)
        )->when(
            $ksm !== '',
            fn ($c) => $c->filter(fn (LeaveRequest $l) => ($l->doctor?->ksm_name ?? '') === $ksm)
        )->when(
            mb_strlen($search) >= 2,
            fn ($c) => $c->filter(fn (LeaveRequest $l) => str_contains(mb_strtolower($l->doctor?->full_name ?? ''), mb_strtolower($search)))
        )->values();

        return response()->json([
            'counts' => $counts,
            'ksm_options' => $ksmOptions,
            'data' => $filtered->map(fn (LeaveRequest $l) => $this->formatDashboardLeave($l, $user))->values(),
        ]);
    }

    public function showLeave(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'approvals.role',
            'approvals.actor',
        ])->findOrFail($id);

        Gate::authorize('view', $leave);

        return response()->json([
            'data' => $this->formatDashboardLeave($leave, $request->user()),
        ]);
    }

    private function formatDashboardLeave(LeaveRequest $l, User $user): array
    {
        $ksmChairName = null;
        if (!empty($l->doctor?->ksm_name)) {
            $ksmChairName = $l->doctor->is_ksm_chair
                ? $l->doctor->full_name
                : Doctor::query()
                    ->where('ksm_name', $l->doctor->ksm_name)
                    ->where('is_ksm_chair', true)
                    ->where('is_active', true)
                    ->value('full_name');
        }

        return [
            'id' => $l->id,
            'doctor_name' => $l->doctor?->full_name ?? '-',
            'specialty' => $l->doctor?->specialty ?? '-',
            'ksm_name' => $l->doctor?->ksm_name,
            'ksm_chair_name' => $ksmChairName,
            'start_date' => $l->start_date->toDateString(),
            'end_date' => $l->end_date->toDateString(),
            'leave_dates' => $l->leave_dates,
            'date_label' => $l->formattedDateLabel(),
            'duration_days' => $l->duration_days,
            'leave_reason_category' => $l->leave_reason_category,
            'custom_leave_reason' => $l->custom_leave_reason,
            'status' => $l->status,
            'reviewer_note' => $l->reviewer_note,
            'cancel_reason' => $l->cancel_reason,
            'cancelled_at' => $l->cancelled_at?->toIso8601String(),
            'submitted_at' => $l->submitted_at?->toIso8601String(),
            'poli_replacement' => $l->poliReplacementDoctor?->full_name,
            'igd_replacement' => $l->effectiveIgdReplacementDoctor()?->full_name,
            'visite_replacement' => $l->effectiveVisiteReplacementDoctor()?->full_name,
            'can_approve' => Gate::forUser($user)->allows('approve', $l),
            'can_delete' => Gate::forUser($user)->allows('delete', $l),
            'approvals' => $l->approvals->where('status', '!=', 'skipped')->map(fn (LeaveRequestApproval $a) => [
                'step_order' => $a->step_order,
                'role_name' => $a->role_name,
                'status' => $a->status,
                'actor_name' => $a->actor?->name,
                'note' => $a->note,
                'acted_at' => $a->acted_at?->toIso8601String(),
            ])->values(),
        ];
    }

    public function approveLeave(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::with('approvals.role')->findOrFail($id);
        Gate::authorize('approve', $leave);
        $this->leaveWorkflow->approve($leave, $request->user());

        return response()->json(['message' => 'Pengajuan cuti berhasil disetujui.']);
    }

    public function rejectLeave(RejectLeaveRequest $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::with('approvals.role')->findOrFail($id);
        Gate::authorize('reject', $leave);
        $this->leaveWorkflow->reject($leave, $request->user(), $request->validated()['reviewer_note']);

        return response()->json(['message' => 'Pengajuan cuti berhasil ditolak.']);
    }

    public function destroyLeave(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::findOrFail($id);
        Gate::authorize('delete', $leave);
        $leave->delete();

        return response()->json(['message' => 'Data cuti berhasil dihapus.']);
    }

    public function leaveReports(Request $request): JsonResponse
    {
        $period = trim((string) $request->query('period', 'all'));
        $status = trim((string) $request->query('status', ''));
        $ksm = trim((string) $request->query('ksm', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $ksmOptions = Doctor::query()
            ->whereNotNull('ksm_name')
            ->where('ksm_name', '!=', '')
            ->distinct()
            ->orderBy('ksm_name')
            ->pluck('ksm_name')
            ->values();

        $query = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
        ])->orderByDesc('submitted_at');

        if ($period !== 'all' && $period !== '' && preg_match('/^\d{4}-\d{2}$/', $period)) {
            $monthStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth()->toDateString();
            $monthEnd = Carbon::createFromFormat('Y-m', $period)->endOfMonth()->toDateString();
            $query->whereDate('start_date', '<=', $monthEnd)->whereDate('end_date', '>=', $monthStart);
        }

        if (in_array($status, ['pending', 'disetujui', 'ditolak', 'dibatalkan'], true)) {
            $query->where('status', $status);
        }

        if ($ksm !== '') {
            $query->whereHas('doctor', fn ($dq) => $dq->where('ksm_name', $ksm));
        }

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->whereHas('doctor', fn ($dq) => $dq->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]));
        }

        $leaves = $query->get();

        return response()->json([
            'ksm_options' => $ksmOptions,
            'summary' => [
                'total_requests' => $leaves->count(),
                'approved_requests' => $leaves->where('status', 'disetujui')->count(),
                'pending_requests' => $leaves->where('status', 'pending')->count(),
                'rejected_requests' => $leaves->where('status', 'ditolak')->count(),
                'cancelled_requests' => $leaves->where('status', 'dibatalkan')->count(),
                'total_approved_days' => (int) $leaves->where('status', 'disetujui')->sum('duration_days'),
            ],
            'data' => $leaves->map(fn (LeaveRequest $l) => [
                'id' => $l->id,
                'doctor_name' => $l->doctor?->full_name ?? '-',
                'specialty' => $l->doctor?->specialty ?? '-',
                'start_date' => $l->start_date->toDateString(),
                'end_date' => $l->end_date->toDateString(),
                'leave_dates' => $l->leave_dates,
                'date_label' => $l->formattedDateLabel(),
                'duration_days' => $l->duration_days,
                'leave_reason_category' => $l->leave_reason_category,
                'status' => $l->status,
            ])->values(),
        ]);
    }

    public function jasmed(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $all = JasmedItem::with('doctor')->orderByDesc('service_date')->get();
        $counts = [
            'all' => $all->count(),
            'pending' => $all->where('status', 'pending')->count(),
            'terverifikasi' => $all->where('status', 'terverifikasi')->count(),
            'cair' => $all->where('status', 'cair')->count(),
        ];

        $filtered = $all->when(
            in_array($status, ['pending', 'terverifikasi', 'cair'], true),
            fn ($c) => $c->where('status', $status)
        )->when(
            mb_strlen($search) >= 2,
            fn ($c) => $c->filter(fn (JasmedItem $j) => str_contains(mb_strtolower($j->doctor?->full_name ?? ''), mb_strtolower($search)))
        )->values();

        return response()->json([
            'counts' => $counts,
            'amounts' => [
                'pending' => (float) $all->where('status', 'pending')->sum('amount'),
                'terverifikasi' => (float) $all->where('status', 'terverifikasi')->sum('amount'),
                'cair' => (float) $all->where('status', 'cair')->sum('amount'),
            ],
            'data' => $filtered->map(fn (JasmedItem $j) => [
                'id' => $j->id,
                'doctor_name' => $j->doctor?->full_name ?? '-',
                'service_type' => $j->service_type,
                'patient_label' => $j->patient_label,
                'amount' => (float) $j->amount,
                'status' => $j->status,
                'service_date' => $j->service_date?->toDateString(),
            ])->values(),
        ]);
    }

    public function storeJasmed(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_id' => 'required|exists:patients,id',
            'service_type' => 'required|string|max:120',
            'amount' => 'required|numeric|min:0',
            'service_date' => 'required|date|after_or_equal:today',
        ]);

        $patient = Patient::findOrFail($validated['patient_id']);
        $patientLabel = $patient->location_label
            ? "{$patient->full_name} ({$patient->location_label})"
            : $patient->full_name;

        $serviceDate = Carbon::parse($validated['service_date']);

        $item = JasmedItem::create([
            'doctor_id' => $validated['doctor_id'],
            'service_type' => $validated['service_type'],
            'patient_label' => $patientLabel,
            'amount' => $validated['amount'],
            'status' => 'pending',
            'service_date' => $serviceDate,
            'period_key' => $serviceDate->format('Y-m'),
        ]);

        return response()->json(['message' => 'Tagihan jasa medis baru berhasil ditambahkan.', 'id' => $item->id], 201);
    }

    public function verifyJasmed(int $id): JsonResponse
    {
        $item = JasmedItem::findOrFail($id);
        $item->update(['status' => 'terverifikasi', 'verified_at' => Carbon::now()]);

        return response()->json(['message' => 'Jasmed berhasil diverifikasi.']);
    }

    public function disburseJasmed(int $id): JsonResponse
    {
        $item = JasmedItem::findOrFail($id);
        $item->update(['status' => 'cair', 'disbursed_at' => Carbon::now()]);

        return response()->json(['message' => 'Jasmed berhasil dicairkan.']);
    }

    public function destroyJasmed(int $id): JsonResponse
    {
        $item = JasmedItem::findOrFail($id);
        $item->delete();

        return response()->json(['message' => 'Tagihan jasa medis berhasil dihapus.']);
    }

    public function searchDoctors(Request $request): JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $query = Doctor::query()->where('is_active', true)->orderBy('full_name');

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(specialty) LIKE ?', ["%{$escaped}%"]);
            });
        }

        return response()->json([
            'data' => $query->limit(30)->get(['id', 'full_name', 'specialty'])->map(fn (Doctor $d) => [
                'id' => $d->id,
                'label' => $d->full_name,
                'sublabel' => $d->specialty,
            ])->values(),
        ]);
    }

    public function searchPatients(Request $request): JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $query = Patient::query()->orderBy('full_name');

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(medical_record_no) LIKE ?', ["%{$escaped}%"]);
            });
        }

        return response()->json([
            'data' => $query->limit(30)->get(['id', 'full_name', 'medical_record_no', 'location_label'])->map(fn (Patient $p) => [
                'id' => $p->id,
                'label' => $p->full_name,
                'sublabel' => $p->medical_record_no,
            ])->values(),
        ]);
    }

    public function patients(Request $request): JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);
        $query = Patient::orderBy('full_name');

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]);
        }

        return response()->json([
            'data' => $query->limit(100)->get()->values(),
        ]);
    }

    public function storePatient(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'medical_record_no' => 'required|string|max:30|unique:patients,medical_record_no',
            'full_name' => 'required|string|max:150',
            'age_years' => 'required|integer|min:0|max:150',
            'care_type' => 'required|string|max:50',
            'location_label' => 'required|string|max:100',
            'clinical_note' => 'nullable|string',
        ]);

        $patient = Patient::create([
            'medical_record_no' => $validated['medical_record_no'],
            'full_name' => $validated['full_name'],
            'age_years' => $validated['age_years'],
            'care_type' => $validated['care_type'],
            'location_label' => $validated['location_label'],
            'clinical_note' => $validated['clinical_note'] ?? '-',
        ]);

        return response()->json(['message' => "Data pasien {$patient->full_name} berhasil ditambahkan.", 'id' => $patient->id], 201);
    }

    public function updatePatient(Request $request, int $id): JsonResponse
    {
        $patient = Patient::findOrFail($id);
        $validated = $request->validate([
            'medical_record_no' => ['required', 'string', 'max:30', Rule::unique('patients', 'medical_record_no')->ignore($patient->id)],
            'full_name' => 'required|string|max:150',
            'age_years' => 'required|integer|min:0|max:150',
            'care_type' => 'required|string|max:50',
            'location_label' => 'required|string|max:100',
            'clinical_note' => 'nullable|string',
        ]);

        $patient->update([
            'medical_record_no' => $validated['medical_record_no'],
            'full_name' => $validated['full_name'],
            'age_years' => $validated['age_years'],
            'care_type' => $validated['care_type'],
            'location_label' => $validated['location_label'],
            'clinical_note' => $validated['clinical_note'] ?? '-',
        ]);

        return response()->json(['message' => "Data pasien {$patient->full_name} berhasil diperbarui."]);
    }

    public function destroyPatient(int $id): JsonResponse
    {
        $patient = Patient::findOrFail($id);
        $patient->delete();

        return response()->json(['message' => 'Data pasien berhasil dihapus.']);
    }

    public function visits(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $all = PatientVisit::with(['patient', 'doctor'])->orderByDesc('visit_date')->orderBy('scheduled_at')->get();
        $counts = [
            'all' => $all->count(),
            'belum_visit' => $all->where('visit_status', 'belum_visit')->count(),
            'sudah_visit' => $all->where('visit_status', 'sudah_visit')->count(),
        ];

        $filtered = $all->when(
            in_array($status, ['belum_visit', 'sudah_visit'], true),
            fn ($c) => $c->where('visit_status', $status)
        )->when(
            mb_strlen($search) >= 2,
            fn ($c) => $c->filter(function (PatientVisit $v) use ($search) {
                $needle = mb_strtolower($search);
                return str_contains(mb_strtolower($v->patient?->full_name ?? ''), $needle)
                    || str_contains(mb_strtolower($v->doctor?->full_name ?? ''), $needle);
            })
        )->values();

        return response()->json([
            'counts' => $counts,
            'data' => $filtered->map(fn (PatientVisit $v) => [
                'id' => $v->id,
                'patient_name' => $v->patient?->full_name ?? '-',
                'doctor_name' => $v->doctor?->full_name ?? '-',
                'visit_date' => $v->visit_date?->toDateString(),
                'scheduled_time' => $v->scheduled_at?->format('H:i'),
                'visit_status' => $v->visit_status,
            ])->values(),
        ]);
    }

    public function storeVisit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_id' => 'required|exists:patients,id',
            'visit_date' => 'required|date|after_or_equal:today',
            'scheduled_time' => 'required|date_format:H:i',
        ]);

        $scheduledAt = Carbon::parse($validated['visit_date'] . ' ' . $validated['scheduled_time']);

        $visit = PatientVisit::create([
            'doctor_id' => $validated['doctor_id'],
            'patient_id' => $validated['patient_id'],
            'visit_date' => $validated['visit_date'],
            'scheduled_at' => $scheduledAt,
            'visit_status' => 'belum_visit',
        ]);

        return response()->json(['message' => 'Jadwal visite pasien berhasil ditambahkan.', 'id' => $visit->id], 201);
    }

    public function updateVisitStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'visit_status' => 'required|in:belum_visit,sudah_visit',
        ]);
        $visit = PatientVisit::findOrFail($id);
        $visit->update([
            'visit_status' => $validated['visit_status'],
            'visited_at' => $validated['visit_status'] === 'sudah_visit' ? Carbon::now() : null,
        ]);

        return response()->json(['message' => 'Status jadwal visite berhasil diperbarui.']);
    }

    public function destroyVisit(int $id): JsonResponse
    {
        $visit = PatientVisit::findOrFail($id);
        $visit->delete();

        return response()->json(['message' => 'Jadwal visite pasien berhasil dihapus.']);
    }

    public function users(Request $request): JsonResponse
    {
        $role = trim((string) $request->query('role', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);
        $showTrashed = $role === 'trashed';

        $query = ($showTrashed ? User::onlyTrashed() : User::query())
            ->with(['roles', 'doctor'])
            ->orderBy('name');

        if ($role !== '' && !$showTrashed) {
            if ($role === UserRole::Doctor->value) {
                $query->whereHas('roles', fn ($rq) => $rq->whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value]));
            } else {
                $query->whereHas('roles', fn ($rq) => $rq->where('name', $role));
            }
        }
        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(username) LIKE ?', ["%{$escaped}%"]);
            });
        }

        $allDoctorCount = User::whereHas('roles', fn ($rq) => $rq->whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value]))->count();
        $roleSummary = Role::withCount('users')->orderBy('id')->get()->map(fn (Role $r) => [
            'id' => $r->id,
            'name' => $r->name,
            'display_name' => $r->display_name,
            'users_count' => $r->name === UserRole::Doctor->value ? $allDoctorCount : $r->users_count,
        ])->values();

        $ksmOptions = Doctor::query()
            ->whereNotNull('ksm_name')
            ->where('ksm_name', '!=', '')
            ->distinct()
            ->orderBy('ksm_name')
            ->pluck('ksm_name')
            ->values();

        return response()->json([
            'total_users' => User::count(),
            'trashed_count' => User::onlyTrashed()->count(),
            'role_summary' => $roleSummary,
            'ksm_options' => $ksmOptions,
            'data' => $query->limit(150)->get()->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'email' => $u->email,
                'role_ids' => $u->roles->pluck('id')->values(),
                'role_names' => $u->roles->pluck('name')->values(),
                'roles' => $u->roles->pluck('display_name')->values(),
                'doctor_code' => $u->doctor?->doctor_code,
                'specialty' => $u->doctor?->specialty,
                'ksm_name' => $u->doctor?->ksm_name,
                'is_ksm_chair' => (bool) ($u->doctor?->is_ksm_chair ?? false),
                'deleted_at' => $u->deleted_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $doctorRoleIds = Role::whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value])->pluck('id')->all();
        $selectedRoleIds = array_map('intval', (array) $request->input('roles', []));
        $hasDoctorRole = !empty(array_intersect($doctorRoleIds, $selectedRoleIds));

        $trashedUser = null;
        foreach (['username', 'email', 'nik'] as $field) {
            if (!$trashedUser && $request->filled($field)) {
                $trashedUser = User::onlyTrashed()->where($field, trim((string) $request->input($field)))->first();
            }
        }

        $rules = [
            'name' => 'required|string|max:150',
            'nik' => ['required', 'string', 'max:32', Rule::unique('users', 'nik')->ignore($trashedUser?->id)],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($trashedUser?->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($trashedUser?->id)],
            'password' => 'required|string|min:6',
            'roles' => 'required|array|size:1',
            'roles.*' => 'integer|exists:roles,id',
        ];
        if ($hasDoctorRole) {
            $existingDoctorId = $trashedUser ? Doctor::withTrashed()->where('user_id', $trashedUser->id)->value('id') : null;
            $rules['doctor_code'] = ['required', 'string', 'max:30', Rule::unique('doctors', 'doctor_code')->ignore($existingDoctorId)];
            $rules['ksm_name'] = 'required_without:specialty|nullable|string|max:120';
            $rules['specialty'] = 'required_without:ksm_name|nullable|string|max:100';
            $rules['is_ksm_chair'] = 'nullable|boolean';
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $selectedRoleIds, $hasDoctorRole, $trashedUser) {
            if ($trashedUser) {
                $trashedUser->restore();
                $trashedUser->update([
                    'name' => $validated['name'],
                    'nik' => $validated['nik'] ?? $trashedUser->nik,
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
                $user = $trashedUser;
            } else {
                $user = User::create([
                    'name' => $validated['name'],
                    'nik' => $validated['nik'] ?? null,
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
            }
            $user->roles()->sync($selectedRoleIds);

            if ($hasDoctorRole) {
                $ksmName = $validated['ksm_name'] ?? $validated['specialty'] ?? null;
                $specialty = $validated['specialty'] ?? $ksmName ?? '-';
                $existingDoctor = Doctor::withTrashed()->where('user_id', $user->id)->first();
                if ($existingDoctor) {
                    if ($existingDoctor->trashed()) {
                        $existingDoctor->restore();
                    }
                    $existingDoctor->update([
                        'doctor_code' => $validated['doctor_code'],
                        'full_name' => $validated['name'],
                        'specialty' => $specialty,
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => (bool) ($validated['is_ksm_chair'] ?? false),
                        'is_active' => true,
                    ]);
                } else {
                    Doctor::create([
                        'user_id' => $user->id,
                        'doctor_code' => $validated['doctor_code'],
                        'full_name' => $validated['name'],
                        'specialty' => $specialty,
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => (bool) ($validated['is_ksm_chair'] ?? false),
                        'annual_leave_quota' => 12,
                        'is_active' => true,
                    ]);
                }
            }
        });

        $message = $trashedUser
            ? "Akun user \"{$validated['name']}\" yang sebelumnya dihapus berhasil dipulihkan dan diperbarui."
            : "Akun user \"{$validated['name']}\" berhasil dibuat.";

        return response()->json(['message' => $message], $trashedUser ? 200 : 201);
    }

    public function updateUser(Request $request, int $id): JsonResponse
    {
        $user = User::with(['roles', 'doctor'])->findOrFail($id);
        $doctorRoleIds = Role::whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value])->pluck('id')->all();
        $adminRoleId = Role::where('name', UserRole::Admin->value)->value('id');
        $selectedRoleIds = array_map('intval', (array) $request->input('roles', []));
        $hasDoctorRole = !empty(array_intersect($doctorRoleIds, $selectedRoleIds));

        if ($user->id === $request->user()->id && $adminRoleId && !in_array((int) $adminRoleId, $selectedRoleIds, true)) {
            return response()->json(['message' => 'Anda tidak dapat mencabut role Admin dari akun Anda sendiri.'], 422);
        }

        $rules = [
            'name' => 'required|string|max:150',
            'nik' => ['required', 'string', 'max:32', Rule::unique('users', 'nik')->ignore($user->id)],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'roles' => 'required|array|size:1',
            'roles.*' => 'integer|exists:roles,id',
        ];
        if ($hasDoctorRole) {
            $existingDoctorId = $user->doctor?->id;
            $rules['doctor_code'] = ['required', 'string', 'max:30', Rule::unique('doctors', 'doctor_code')->ignore($existingDoctorId)];
            $rules['ksm_name'] = 'required_without:specialty|nullable|string|max:120';
            $rules['specialty'] = 'required_without:ksm_name|nullable|string|max:100';
            $rules['is_ksm_chair'] = 'nullable|boolean';
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($user, $validated, $selectedRoleIds, $hasDoctorRole) {
            $update = [
                'name' => $validated['name'],
                'nik' => array_key_exists('nik', $validated) ? ($validated['nik'] ?: null) : $user->nik,
                'username' => $validated['username'],
                'email' => $validated['email'],
            ];
            if (!empty($validated['password'])) {
                $update['password'] = Hash::make($validated['password']);
            }
            $user->update($update);
            $user->roles()->sync($selectedRoleIds);

            if ($hasDoctorRole) {
                $ksmName = $validated['ksm_name'] ?? ($validated['specialty'] ?? null);
                $specialty = $validated['specialty'] ?? ($ksmName ?? '');
                $user->doctor()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'doctor_code' => $validated['doctor_code'],
                        'full_name' => $validated['name'],
                        'specialty' => $specialty,
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => (bool) ($validated['is_ksm_chair'] ?? false),
                        'is_active' => true,
                    ]
                );
            }
        });

        return response()->json(['message' => "Akun user \"{$validated['name']}\" berhasil diperbarui."]);
    }

    public function restoreUser(int $id): JsonResponse
    {
        $user = User::onlyTrashed()->with('doctor')->findOrFail($id);
        DB::transaction(function () use ($user) {
            $user->restore();
            if ($user->doctor && $user->doctor->trashed()) {
                $user->doctor->restore();
                $user->doctor->update(['is_active' => true]);
            }
        });

        return response()->json(['message' => "Akun user \"{$user->name}\" berhasil dipulihkan."]);
    }

    public function destroyUser(Request $request, int $id): JsonResponse
    {
        if ($id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun Anda sendiri.'], 422);
        }
        $user = User::with('doctor')->findOrFail($id);
        DB::transaction(function () use ($user, $request) {
            if ($user->doctor) {
                $user->doctor->update(['is_active' => false]);
                $user->doctor->delete();
            }
            $user->delete();
            AuditLog::create([
                'actor_user_id' => $request->user()->id,
                'action' => 'USER_DELETED_API',
                'target_type' => 'User',
                'target_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);
        });

        return response()->json(['message' => 'Akun user berhasil dihapus.']);
    }

    public function permissions(): JsonResponse
    {
        $perms = Permission::orderBy('group')->orderBy('name')->get()->map(fn (Permission $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'group' => $p->group,
            'description' => $p->description,
        ])->values();

        return response()->json(['data' => $perms]);
    }

    public function roles(): JsonResponse
    {
        $roles = Role::with('permissions:id')->withCount(['users', 'permissions'])->orderBy('id')->get();
        $systemRoles = UserRole::values();

        return response()->json([
            'data' => $roles->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'display_name' => $r->display_name,
                'description' => $r->description,
                'is_system' => in_array($r->name, $systemRoles, true),
                'users_count' => $r->users_count,
                'permissions_count' => $r->permissions_count,
                'permission_ids' => $r->permissions->pluck('id')->values(),
            ])->values(),
        ]);
    }

    public function storeRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $baseSlug = Str::slug($validated['display_name'], '_');
        if ($baseSlug === '') {
            $baseSlug = 'custom_role';
        }
        $slug = $baseSlug;
        $i = 1;
        while (Role::where('name', $slug)->exists()) {
            $slug = "{$baseSlug}_{$i}";
            $i++;
        }

        $role = DB::transaction(function () use ($validated, $slug) {
            $role = Role::create([
                'name' => $slug,
                'display_name' => $validated['display_name'],
                'description' => $validated['description'] ?? null,
            ]);
            $role->permissions()->sync($validated['permissions'] ?? []);
            return $role;
        });

        return response()->json(['message' => "Role \"{$role->display_name}\" berhasil ditambahkan.", 'id' => $role->id], 201);
    }

    public function updateRole(Request $request, int $id): JsonResponse
    {
        $role = Role::with('permissions')->findOrFail($id);
        $validated = $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $permissionIds = array_map('intval', $validated['permissions'] ?? []);
        if ($role->name === UserRole::Admin->value) {
            $lockedPermIds = Permission::whereIn('name', [
                PermissionName::DashboardView->value,
                PermissionName::UserView->value,
                PermissionName::UserEdit->value,
                PermissionName::RoleView->value,
                PermissionName::RoleEdit->value,
            ])->pluck('id')->all();
            $permissionIds = array_values(array_unique(array_merge($permissionIds, $lockedPermIds)));
        }

        DB::transaction(function () use ($role, $validated, $permissionIds) {
            $role->update([
                'display_name' => $validated['display_name'],
                'description' => $validated['description'] ?? null,
            ]);
            $role->permissions()->sync($permissionIds);
        });

        return response()->json(['message' => "Role \"{$validated['display_name']}\" berhasil diperbarui."]);
    }

    public function destroyRole(int $id): JsonResponse
    {
        $role = Role::withCount('users')->findOrFail($id);
        if (in_array($role->name, UserRole::values(), true)) {
            return response()->json(['message' => 'Role sistem tidak dapat dihapus.'], 422);
        }
        if ($role->users_count > 0) {
            return response()->json(['message' => 'Role masih digunakan oleh user aktif.'], 422);
        }
        $role->delete();

        return response()->json(['message' => 'Role berhasil dihapus.']);
    }

    public function workflows(): JsonResponse
    {
        $workflows = ApprovalWorkflow::with('steps.role')->orderBy('id')->get();

        return response()->json([
            'data' => $workflows->map(fn (ApprovalWorkflow $w) => [
                'id' => $w->id,
                'name' => $w->name,
                'description' => $w->description,
                'is_active' => (bool) $w->is_active,
                'is_default' => (bool) $w->is_default,
                'steps' => $w->steps->map(fn ($s) => [
                    'step_order' => $s->step_order,
                    'name' => $s->name,
                    'role_id' => $s->role_id,
                    'role' => $s->role?->display_name,
                ])->values(),
            ])->values(),
        ]);
    }

    public function storeWorkflow(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'steps' => 'required|array|min:1',
            'steps.*.name' => 'required|string|max:100',
            'steps.*.role_id' => 'required|integer|exists:roles,id',
        ]);

        $workflow = DB::transaction(function () use ($validated) {
            $isDefault = (bool) ($validated['is_default'] ?? false);
            $isActive = $isDefault ? true : (bool) ($validated['is_active'] ?? true);
            if ($isDefault) {
                ApprovalWorkflow::where('is_default', true)->update(['is_default' => false]);
            }
            $wf = ApprovalWorkflow::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $isActive,
                'is_default' => $isDefault,
            ]);
            foreach (array_values($validated['steps']) as $idx => $step) {
                ApprovalWorkflowStep::create([
                    'workflow_id' => $wf->id,
                    'step_order' => $idx + 1,
                    'name' => $step['name'],
                    'role_id' => $step['role_id'],
                    'is_required' => true,
                ]);
            }
            return $wf;
        });

        return response()->json(['message' => "Workflow \"{$workflow->name}\" berhasil ditambahkan.", 'id' => $workflow->id], 201);
    }

    public function updateWorkflow(Request $request, int $id): JsonResponse
    {
        $wf = ApprovalWorkflow::with('steps')->findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'steps' => 'required|array|min:1',
            'steps.*.name' => 'required|string|max:100',
            'steps.*.role_id' => 'required|integer|exists:roles,id',
        ]);

        $isDefault = (bool) ($validated['is_default'] ?? $wf->is_default);
        $isActive = $isDefault ? true : (bool) ($validated['is_active'] ?? false);

        if ($wf->is_default && !$isDefault && !ApprovalWorkflow::where('id', '!=', $wf->id)->where('is_default', true)->exists()) {
            return response()->json(['message' => 'Sistem wajib memiliki minimal 1 workflow default aktif.'], 422);
        }

        DB::transaction(function () use ($wf, $validated, $isDefault, $isActive) {
            if ($isDefault) {
                ApprovalWorkflow::where('id', '!=', $wf->id)->where('is_default', true)->update(['is_default' => false]);
            }
            $wf->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $isActive,
                'is_default' => $isDefault,
            ]);
            $wf->steps()->delete();
            foreach (array_values($validated['steps']) as $idx => $step) {
                ApprovalWorkflowStep::create([
                    'workflow_id' => $wf->id,
                    'step_order' => $idx + 1,
                    'name' => $step['name'],
                    'role_id' => $step['role_id'],
                    'is_required' => true,
                ]);
            }
        });

        return response()->json(['message' => "Workflow \"{$validated['name']}\" berhasil diperbarui."]);
    }

    public function destroyWorkflow(int $id): JsonResponse
    {
        $wf = ApprovalWorkflow::findOrFail($id);
        if ($wf->is_default) {
            return response()->json(['message' => 'Workflow default tidak dapat dihapus.'], 422);
        }
        $wf->delete();

        return response()->json(['message' => 'Workflow berhasil dihapus.']);
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = Notification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(80)
            ->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'type' => $n->type,
                'is_read' => (bool) $n->is_read,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values();

        return response()->json(['data' => $items]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => Carbon::now()]);

        return response()->json(['message' => 'Semua notifikasi ditandai dibaca.']);
    }

    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        $notif = Notification::where('user_id', $request->user()->id)->findOrFail($id);
        $notif->update(['is_read' => true, 'read_at' => Carbon::now()]);

        return response()->json(['message' => 'Notifikasi ditandai dibaca.']);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);
        $action = trim((string) $request->query('action', ''));
        $targetType = trim((string) $request->query('target_type', ''));

        $query = AuditLog::query()
            ->with('actor')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($targetType !== '') {
            $query->where('target_type', $targetType);
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('action', 'like', "%{$escaped}%")
                    ->orWhere('target_type', 'like', "%{$escaped}%")
                    ->orWhere('ip_address', 'like', "%{$escaped}%")
                    ->orWhereHas('actor', function ($actorQuery) use ($escaped) {
                        $actorQuery->where('name', 'like', "%{$escaped}%")
                            ->orWhere('username', 'like', "%{$escaped}%");
                    });
            });
        }

        $items = $query->limit(100)->get()->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'actor_name' => $log->actor?->name ?? 'System / Unknown',
            'actor_username' => $log->actor?->username ?? '-',
            'action' => $log->action,
            'target_type' => $log->target_type,
            'target_id' => $log->target_id,
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at?->toIso8601String(),
        ])->values();

        return response()->json([
            'data' => $items,
            'counts' => [
                'total' => AuditLog::count(),
                'today' => AuditLog::whereDate('created_at', today())->count(),
                'unique_actors' => AuditLog::distinct('actor_user_id')->count('actor_user_id'),
            ],
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action')->values(),
            'target_types' => AuditLog::query()->select('target_type')->distinct()->orderBy('target_type')->pluck('target_type')->values(),
        ]);
    }
}
