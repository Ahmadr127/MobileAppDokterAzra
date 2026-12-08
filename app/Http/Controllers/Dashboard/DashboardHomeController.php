<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Models\ApprovalWorkflow;
use App\Models\Doctor;
use App\Models\JasmedItem;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardHomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $pendingLeaveCount = 0;
        $actionableLeaveCount = 0;
        $approvedLeaveCount = 0;
        $rejectedLeaveCount = 0;
        $cancelledLeaveCount = 0;
        $recentLeaves = collect();

        if ($user->hasPermission(PermissionName::LeaveView)) {
            $pendingLeaveCount = LeaveRequest::where('status', 'pending')->count();

            if ($user->canApproveLeaves()) {
                $roleIds = $user->roleIds();
                $actionableLeaveCount = LeaveRequest::where('status', 'pending')
                    ->whereHas('approvals', function ($q) use ($roleIds) {
                        $q->where('leave_request_approvals.status', 'pending')
                            ->whereColumn('leave_request_approvals.step_order', 'leave_requests.current_step_order')
                            ->whereIn('leave_request_approvals.role_id', $roleIds);
                    })
                    ->count();
            }

            $approvedLeaveCount = LeaveRequest::where('status', 'disetujui')->count();
            $rejectedLeaveCount = LeaveRequest::where('status', 'ditolak')->count();
            $cancelledLeaveCount = LeaveRequest::where('status', 'dibatalkan')->count();

            $recentLeaves = LeaveRequest::with(['doctor', 'workflow', 'approvals.role', 'approvals.actor'])
                ->visibleForDashboardUser($user)
                ->orderByDesc('submitted_at')
                ->limit(5)
                ->get();
        }

        $stats = [
            'pending_leaves' => $pendingLeaveCount,
            'actionable_leaves' => $actionableLeaveCount,
            'approved_leaves' => $approvedLeaveCount,
            'rejected_leaves' => $rejectedLeaveCount,
            'cancelled_leaves' => $cancelledLeaveCount,
            'total_users' => $user->hasPermission(PermissionName::UserView) ? User::count() : null,
            'total_roles' => $user->hasPermission(PermissionName::RoleView) ? Role::count() : null,
            'total_workflows' => $user->hasPermission(PermissionName::WorkflowView) ? ApprovalWorkflow::count() : null,
            'total_doctors' => $user->hasPermission(PermissionName::UserView) ? Doctor::where('is_active', true)->count() : null,
            'total_patients' => $user->hasPermission(PermissionName::PatientView) ? Patient::count() : null,
            'visits_today' => $user->hasPermission(PermissionName::VisitView) ? PatientVisit::whereDate('scheduled_at', Carbon::today())->count() : null,
            'pending_jasmed' => $user->hasPermission(PermissionName::JasmedView) ? JasmedItem::where('status', 'menunggu')->count() : null,
            'unread_notifications' => Notification::where('user_id', $user->id)->where('is_read', false)->count(),
        ];

        return view('dasbor.index', compact('user', 'stats', 'recentLeaves'));
    }
}
