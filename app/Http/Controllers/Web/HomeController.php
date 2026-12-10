<?php

namespace App\Http\Controllers\Web;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $doctor = $user->requireDoctor();

        $pendingLeaveCount = LeaveRequest::where('doctor_id', $doctor->id)
            ->whereIn('status', ['pending', 'approved_l1'])
            ->count();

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
                ->get();
        }

        return view('dokter.beranda', compact(
            'doctor',
            'pendingLeaveCount',
            'canApproveKsm',
            'ksmPendingLeaves'
        ));
    }
}
