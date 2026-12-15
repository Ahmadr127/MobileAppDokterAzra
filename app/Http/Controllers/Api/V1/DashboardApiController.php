<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLeaveRequest;
use App\Models\ApprovalWorkflow;
use App\Models\AuditLog;
use App\Models\JasmedItem;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Role;
use App\Models\User;
use App\Services\LeaveWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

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
            $data['leaves'] = [
                'pending' => LeaveRequest::where('status', 'pending')->count(),
                'approved' => LeaveRequest::where('status', 'disetujui')->count(),
                'rejected' => LeaveRequest::where('status', 'ditolak')->count(),
                'cancelled' => LeaveRequest::where('status', 'dibatalkan')->count(),
            ];
        }

        if ($user->hasPermission(PermissionName::JasmedView)) {
            $data['jasmed'] = [
                'total_items' => JasmedItem::count(),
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
        }
        if ($user->hasPermission(PermissionName::UserView)) {
            $data['users_count'] = User::count();
        }
        if ($user->hasPermission(PermissionName::RoleView)) {
            $data['roles_count'] = Role::count();
        }
        if ($user->hasPermission(PermissionName::WorkflowView)) {
            $data['workflows_count'] = ApprovalWorkflow::count();
        }

        return response()->json($data);
    }

    public function leaves(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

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

        $counts = [
            'all' => $all->count(),
            'pending' => $all->where('status', 'pending')->count(),
            'disetujui' => $all->where('status', 'disetujui')->count(),
            'ditolak' => $all->where('status', 'ditolak')->count(),
            'dibatalkan' => $all->where('status', 'dibatalkan')->count(),
        ];

        $filtered = $all->when(
            in_array($status, ['pending', 'disetujui', 'ditolak', 'dibatalkan'], true),
            fn ($c) => $c->where('status', $status)
        )->when(
            mb_strlen($search) >= 2,
            fn ($c) => $c->filter(fn (LeaveRequest $l) => str_contains(mb_strtolower($l->doctor?->full_name ?? ''), mb_strtolower($search)))
        )->values();

        return response()->json([
            'counts' => $counts,
            'data' => $filtered->map(fn (LeaveRequest $l) => [
                'id' => $l->id,
                'doctor_name' => $l->doctor?->full_name ?? '-',
                'specialty' => $l->doctor?->specialty ?? '-',
                'ksm_name' => $l->doctor?->ksm_name,
                'start_date' => $l->start_date->toDateString(),
                'end_date' => $l->end_date->toDateString(),
                'duration_days' => $l->duration_days,
                'leave_reason_category' => $l->leave_reason_category,
                'custom_leave_reason' => $l->custom_leave_reason,
                'status' => $l->status,
                'reviewer_note' => $l->reviewer_note,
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
                ])->values(),
            ])->values(),
        ]);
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
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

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

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->whereHas('doctor', fn ($dq) => $dq->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]));
        }

        $leaves = $query->get();

        return response()->json([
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

    public function verifyJasmed(int $id): JsonResponse
    {
        $item = JasmedItem::findOrFail($id);
        $item->update(['status' => 'terverifikasi']);

        return response()->json(['message' => 'Jasmed berhasil diverifikasi.']);
    }

    public function disburseJasmed(int $id): JsonResponse
    {
        $item = JasmedItem::findOrFail($id);
        $item->update(['status' => 'cair']);

        return response()->json(['message' => 'Jasmed berhasil dicairkan.']);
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

    public function users(Request $request): JsonResponse
    {
        $role = trim((string) $request->query('role', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);
        $showTrashed = $role === 'trashed';

        $query = ($showTrashed ? User::onlyTrashed() : User::query())
            ->with(['roles', 'doctor'])
            ->orderBy('name');

        if ($role !== '' && !$showTrashed) {
            $query->whereHas('roles', fn ($rq) => $rq->where('name', $role));
        }
        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(username) LIKE ?', ["%{$escaped}%"]);
            });
        }

        return response()->json([
            'trashed_count' => User::onlyTrashed()->count(),
            'data' => $query->limit(150)->get()->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'email' => $u->email,
                'roles' => $u->roles->pluck('display_name')->values(),
                'ksm_name' => $u->doctor?->ksm_name,
                'is_ksm_chair' => (bool) ($u->doctor?->is_ksm_chair ?? false),
                'deleted_at' => $u->deleted_at?->toIso8601String(),
            ])->values(),
        ]);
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
            ]);
        });

        return response()->json(['message' => 'Akun user berhasil dihapus.']);
    }

    public function roles(): JsonResponse
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();

        return response()->json([
            'data' => $roles->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'display_name' => $r->display_name,
                'description' => $r->description,
                'users_count' => $r->users_count,
                'permissions_count' => $r->permissions_count,
            ])->values(),
        ]);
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
                    'role' => $s->role?->display_name,
                ])->values(),
            ])->values(),
        ]);
    }
}
