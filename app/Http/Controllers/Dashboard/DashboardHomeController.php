<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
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

        $pendingL1Count = 0;
        $pendingL2Count = 0;
        $approvedLeaveCount = 0;
        $rejectedLeaveCount = 0;
        $recentLeaves = collect();

        if ($user->hasPermission(PermissionName::LeaveView)) {
            $pendingL1Count = LeaveRequest::where('status', 'pending')
                ->where('approval_stage', 'level_1_review')
                ->count();
            $pendingL2Count = LeaveRequest::where('status', 'pending')
                ->where('approval_stage', 'level_2_review')
                ->count();
            $approvedLeaveCount = LeaveRequest::where('status', 'disetujui')->count();
            $rejectedLeaveCount = LeaveRequest::where('status', 'ditolak')->count();

            $recentLeaves = LeaveRequest::with(['doctor', 'level1Approver', 'level2Approver'])
                ->visibleForDashboardUser($user)
                ->orderByDesc('submitted_at')
                ->limit(5)
                ->get();
        }

        $stats = [
            'pending_l1' => $pendingL1Count,
            'pending_l2' => $pendingL2Count,
            'approved_leaves' => $approvedLeaveCount,
            'rejected_leaves' => $rejectedLeaveCount,
            'total_users' => $user->hasPermission(PermissionName::UserView) ? User::count() : null,
            'total_roles' => $user->hasPermission(PermissionName::RoleView) ? Role::count() : null,
            'total_doctors' => $user->hasPermission(PermissionName::DoctorView) ? Doctor::where('is_active', true)->count() : null,
            'total_patients' => $user->hasPermission(PermissionName::PatientView) ? Patient::count() : null,
            'visits_today' => $user->hasPermission(PermissionName::VisitView) ? PatientVisit::whereDate('scheduled_at', Carbon::today())->count() : null,
            'pending_jasmed' => $user->hasPermission(PermissionName::JasmedView) ? JasmedItem::where('status', 'menunggu')->count() : null,
            'unread_notifications' => Notification::where('user_id', $user->id)->where('is_read', false)->count(),
        ];

        return view('dasbor.index', compact('user', 'stats', 'recentLeaves'));
    }
}
