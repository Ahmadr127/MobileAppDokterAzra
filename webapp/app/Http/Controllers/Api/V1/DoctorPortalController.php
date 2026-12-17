<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLeaveRequest;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\JasmedItem;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use App\Models\Notification;
use App\Models\PatientVisit;
use App\Services\LeaveWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DoctorPortalController extends Controller
{
    public function __construct(
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    public function home(Request $request): JsonResponse
    {
        $user = $request->user();
        $doctor = $user->requireDoctor();

        $myPendingLeaves = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'approvals.role',
            'approvals.actor',
        ])
            ->where('doctor_id', $doctor->id)
            ->where('status', 'pending')
            ->orderByDesc('submitted_at')
            ->get();

        $pendingLeaveCount = $myPendingLeaves->count();

        $replacementAssignments = LeaveRequest::with('doctor')
            ->whereIn('status', ['pending', 'disetujui'])
            ->whereDate('end_date', '>=', Carbon::today()->toDateString())
            ->where(function ($q) use ($doctor) {
                $q->where('poli_replacement_doctor_id', $doctor->id)
                    ->orWhere('igd_replacement_doctor_id', $doctor->id)
                    ->orWhere('visite_replacement_doctor_id', $doctor->id)
                    ->orWhere('igd_visite_replacement_doctor_id', $doctor->id);
            })
            ->orderBy('start_date')
            ->get()
            ->map(function (LeaveRequest $l) use ($doctor) {
                $roles = [];
                if ((int) $l->poli_replacement_doctor_id === $doctor->id) {
                    $roles[] = 'Pengganti Poli';
                }
                if ((int) $l->igd_replacement_doctor_id === $doctor->id) {
                    $roles[] = 'Pengganti IGD';
                }
                if ((int) $l->visite_replacement_doctor_id === $doctor->id) {
                    $roles[] = 'Pengganti Visite';
                }
                if ((int) $l->igd_visite_replacement_doctor_id === $doctor->id && empty($l->igd_replacement_doctor_id) && empty($l->visite_replacement_doctor_id)) {
                    $roles[] = 'Pengganti IGD & Visite';
                }

                return [
                    'id' => $l->id,
                    'doctor_name' => $l->doctor?->full_name ?? '-',
                    'start_date' => $l->start_date->toDateString(),
                    'end_date' => $l->end_date->toDateString(),
                    'leave_dates' => $l->leave_dates,
                    'date_label' => $l->formattedDateLabel(),
                    'duration_days' => $l->duration_days,
                    'status' => $l->status,
                    'assigned_roles' => $roles,
                ];
            })->values();

        $canApproveKsm = $user->hasPermission(PermissionName::LeaveApproveKsm)
            && $doctor->is_ksm_chair
            && !empty($doctor->ksm_name);

        $ksmPendingLeaves = collect();
        if ($canApproveKsm) {
            $ksmPendingLeaves = LeaveRequest::with([
                'doctor',
                'poliReplacementDoctor',
                'igdReplacementDoctor',
                'visiteReplacementDoctor',
                'igdVisiteReplacementDoctor',
                'approvals.role',
            ])
                ->where('status', 'pending')
                ->where('doctor_id', '!=', $doctor->id)
                ->whereHas('doctor', fn ($dq) => $dq->where('ksm_name', $doctor->ksm_name))
                ->whereHas('approvals', function ($aq) {
                    $aq->whereColumn('leave_request_approvals.step_order', 'leave_requests.current_step_order')
                        ->where('leave_request_approvals.status', LeaveRequestApproval::STATUS_PENDING)
                        ->whereHas('role', fn ($rq) => $rq->where('name', UserRole::KetuaKsm->value));
                })
                ->orderByDesc('submitted_at')
                ->get()
                ->map(fn (LeaveRequest $l) => $this->formatLeave($l))
                ->values();
        }

        $unreadNotifications = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'doctor' => [
                'id' => $doctor->id,
                'full_name' => $doctor->full_name,
                'specialty' => $doctor->specialty,
                'ksm_name' => $doctor->ksm_name,
                'is_ksm_chair' => (bool) $doctor->is_ksm_chair,
                'used_leave_days' => $doctor->usedLeaveDays(),
            ],
            'pending_leave_count' => $pendingLeaveCount,
            'my_pending_leaves' => $myPendingLeaves->map(fn (LeaveRequest $l) => $this->formatLeave($l))->values(),
            'unread_notifications' => $unreadNotifications,
            'can_approve_ksm' => $canApproveKsm,
            'ksm_pending_leaves' => $ksmPendingLeaves,
            'replacement_assignments' => $replacementAssignments,
        ]);
    }

    public function visits(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $status = trim((string) $request->query('status', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $all = PatientVisit::with('patient')
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('visit_date')
            ->orderBy('scheduled_at')
            ->get();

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
            fn ($c) => $c->filter(fn (PatientVisit $v) => str_contains(mb_strtolower($v->patient?->full_name ?? ''), mb_strtolower($search)))
        )->values();

        return response()->json([
            'counts' => $counts,
            'data' => $filtered->map(fn (PatientVisit $v) => [
                'id' => $v->id,
                'visit_date' => $v->visit_date?->toDateString(),
                'scheduled_time' => $v->scheduled_at?->format('H:i'),
                'visit_status' => $v->visit_status,
                'patient' => [
                    'id' => $v->patient?->id,
                    'full_name' => $v->patient?->full_name ?? '-',
                    'medical_record_no' => $v->patient?->medical_record_no ?? '-',
                    'care_type' => $v->patient?->care_type ?? '-',
                    'location_label' => $v->patient?->location_label ?? '-',
                    'clinical_note' => $v->patient?->clinical_note,
                ],
            ])->values(),
        ]);
    }

    public function updateVisitStatus(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $validated = $request->validate([
            'visit_status' => 'required|in:belum_visit,sudah_visit',
        ]);

        $visit = PatientVisit::where('doctor_id', $doctor->id)->findOrFail($id);
        $visit->update(['visit_status' => $validated['visit_status']]);

        return response()->json([
            'message' => 'Status visite berhasil diperbarui.',
            'visit_status' => $visit->visit_status,
        ]);
    }

    public function jasmed(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $status = trim((string) $request->query('status', ''));

        $all = JasmedItem::where('doctor_id', $doctor->id)
            ->orderByDesc('service_date')
            ->get();

        $counts = [
            'all' => $all->count(),
            'pending' => $all->where('status', 'pending')->count(),
            'terverifikasi' => $all->where('status', 'terverifikasi')->count(),
            'cair' => $all->where('status', 'cair')->count(),
        ];

        $totals = [
            'all' => (float) $all->sum('amount'),
            'pending' => (float) $all->where('status', 'pending')->sum('amount'),
            'terverifikasi' => (float) $all->where('status', 'terverifikasi')->sum('amount'),
            'cair' => (float) $all->where('status', 'cair')->sum('amount'),
        ];

        $filtered = $all->when(
            in_array($status, ['pending', 'terverifikasi', 'cair'], true),
            fn ($c) => $c->where('status', $status)
        )->values();

        return response()->json([
            'counts' => $counts,
            'totals' => $totals,
            'data' => $filtered->map(fn (JasmedItem $j) => [
                'id' => $j->id,
                'service_type' => $j->service_type,
                'patient_label' => $j->patient_label,
                'amount' => (float) $j->amount,
                'status' => $j->status,
                'service_date' => $j->service_date?->toDateString(),
            ])->values(),
        ]);
    }

    public function leaves(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $status = trim((string) $request->query('status', ''));

        $all = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'approvals.role',
            'approvals.actor',
        ])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('submitted_at')
            ->get();

        $counts = [
            'all' => $all->count(),
            'pending' => $all->where('status', 'pending')->count(),
            'disetujui' => $all->where('status', 'disetujui')->count(),
            'ditolak' => $all->where('status', 'ditolak')->count(),
            'dibatalkan' => $all->where('status', 'dibatalkan')->count(),
        ];

        $ownBlockedRanges = $all->whereIn('status', ['pending', 'disetujui'])
            ->filter(fn (LeaveRequest $l) => $l->end_date->toDateString() >= Carbon::today()->toDateString())
            ->map(fn (LeaveRequest $l) => [
                'start' => $l->start_date->toDateString(),
                'end' => $l->end_date->toDateString(),
                'dates' => $l->leave_dates,
            ]);

        $replacementBlockedRanges = LeaveRequest::query()
            ->where('status', 'disetujui')
            ->where('doctor_id', '!=', $doctor->id)
            ->whereDate('end_date', '>=', Carbon::today()->toDateString())
            ->where(function ($q) use ($doctor) {
                $q->where('poli_replacement_doctor_id', $doctor->id)
                    ->orWhere('igd_replacement_doctor_id', $doctor->id)
                    ->orWhere('visite_replacement_doctor_id', $doctor->id)
                    ->orWhere('igd_visite_replacement_doctor_id', $doctor->id);
            })
            ->orderBy('start_date')
            ->get(['start_date', 'end_date', 'leave_dates'])
            ->map(fn (LeaveRequest $l) => [
                'start' => $l->start_date->toDateString(),
                'end' => $l->end_date->toDateString(),
                'dates' => $l->leave_dates,
            ]);

        $blockedRanges = $ownBlockedRanges->concat($replacementBlockedRanges)->values();

        $filtered = $all->when(
            in_array($status, ['pending', 'disetujui', 'ditolak', 'dibatalkan'], true),
            fn ($c) => $c->where('status', $status)
        )->values();

        return response()->json([
            'used_leave_days' => $doctor->usedLeaveDays(),
            'is_ksm_chair' => (bool) $doctor->is_ksm_chair,
            'ksm_name' => $doctor->ksm_name,
            'counts' => $counts,
            'blocked_ranges' => $blockedRanges,
            'data' => $filtered->map(fn (LeaveRequest $l) => $this->formatLeave($l))->values(),
        ]);
    }

    public function replacementDoctors(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);

        $query = Doctor::query()
            ->where('is_active', true)
            ->where('id', '!=', $doctor->id)
            ->when(!empty($doctor->ksm_name), fn ($q) => $q->where('ksm_name', $doctor->ksm_name))
            ->orderBy('full_name');

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]);
        }

        return response()->json([
            'data' => $query->limit(50)->get(['id', 'full_name', 'specialty', 'ksm_name'])->values(),
        ]);
    }

    public function storeLeave(StoreLeaveRequest $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $leave = $this->leaveWorkflow->submit($doctor, $request->validated());

        return response()->json([
            'message' => 'Pengajuan cuti berhasil dikirim.',
            'data' => $this->formatLeave($leave->load(['doctor', 'approvals.role', 'approvals.actor'])),
        ], 201);
    }

    public function cancelLeave(Request $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::with('approvals')->findOrFail($id);
        Gate::authorize('cancel', $leave);

        $validated = $request->validate([
            'cancel_reason' => 'required|string|min:5|max:500',
        ]);

        DB::transaction(function () use ($leave, $request, $validated) {
            $oldValues = $leave->toArray();

            $leave->update([
                'status' => 'dibatalkan',
                'current_step_order' => null,
                'reviewer_note' => trim($validated['cancel_reason']),
                'reviewed_at' => Carbon::now(),
            ]);

            $leave->approvals()
                ->where('status', LeaveRequestApproval::STATUS_PENDING)
                ->update(['status' => LeaveRequestApproval::STATUS_SKIPPED]);

            AuditLog::create([
                'actor_user_id' => $request->user()->id,
                'action' => 'LEAVE_CANCELLED_BY_DOCTOR',
                'target_type' => 'LeaveRequest',
                'target_id' => $leave->id,
                'old_values' => $oldValues,
                'new_values' => $leave->fresh()->toArray(),
            ]);
        });

        return response()->json([
            'message' => 'Pengajuan cuti berhasil dibatalkan.',
        ]);
    }

    public function approveByKsm(int $id, Request $request): JsonResponse
    {
        $leave = LeaveRequest::with(['doctor', 'approvals.role'])->findOrFail($id);
        Gate::authorize('approve', $leave);

        $this->leaveWorkflow->approve($leave, $request->user());

        return response()->json([
            'message' => 'Pengajuan cuti anggota KSM disetujui.',
        ]);
    }

    public function rejectByKsm(RejectLeaveRequest $request, int $id): JsonResponse
    {
        $leave = LeaveRequest::with(['doctor', 'approvals.role'])->findOrFail($id);
        Gate::authorize('reject', $leave);

        $this->leaveWorkflow->reject($leave, $request->user(), $request->validated()['reviewer_note']);

        return response()->json([
            'message' => 'Pengajuan cuti anggota KSM ditolak.',
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $category = trim((string) $request->query('category', ''));

        $all = Notification::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();

        $counts = [
            'all' => $all->count(),
            'visit' => $all->where('category', 'visit')->count(),
            'jasmed' => $all->where('category', 'jasmed')->count(),
            'cuti' => $all->where('category', 'cuti')->count(),
        ];

        $filtered = $all->when(
            in_array($category, ['visit', 'jasmed', 'cuti'], true),
            fn ($c) => $c->where('category', $category)
        )->values();

        return response()->json([
            'unread_count' => $all->where('is_read', false)->count(),
            'counts' => $counts,
            'data' => $filtered->map(fn (Notification $n) => [
                'id' => $n->id,
                'category' => $n->category,
                'title' => $n->title,
                'body' => $n->body,
                'is_read' => (bool) $n->is_read,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        $notif = Notification::where('user_id', $request->user()->id)->findOrFail($id);
        $notif->update(['is_read' => true]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLeave(LeaveRequest $l): array
    {
        return [
            'id' => $l->id,
            'doctor_name' => $l->doctor?->full_name ?? '-',
            'ksm_name' => $l->doctor?->ksm_name,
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
            'can_cancel' => $l->canBeCancelledByDoctor(),
            'can_print_letter' => $l->status === 'disetujui',
            'poli_replacement' => $l->poliReplacementDoctor?->full_name,
            'igd_replacement' => $l->effectiveIgdReplacementDoctor()?->full_name,
            'visite_replacement' => $l->effectiveVisiteReplacementDoctor()?->full_name,
            'approvals' => $l->approvals
                ->where('status', '!=', 'skipped')
                ->map(fn (LeaveRequestApproval $a) => [
                    'step_order' => $a->step_order,
                    'role_name' => $a->role_name,
                    'status' => $a->status,
                    'actor_name' => $a->actor?->name,
                    'acted_at' => $a->acted_at?->toIso8601String(),
                    'note' => $a->note,
                ])->values(),
        ];
    }
}
