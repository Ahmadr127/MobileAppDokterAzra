<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionName::LeaveView)
            || $user->hasPermission(PermissionName::PortalDoctor);
    }

    public function view(User $user, LeaveRequest $leave): bool
    {
        if ($user->hasPermission(PermissionName::LeaveView)) {
            return true;
        }

        return $user->doctor?->id === $leave->doctor_id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionName::LeaveCreate)
            && $user->doctor()->exists();
    }

    public function approveL1(User $user, LeaveRequest $leave): bool
    {
        return $user->hasPermission(PermissionName::LeaveApproveManager)
            && $leave->status === 'pending'
            && $leave->approval_stage === 'level_1_review';
    }

    public function rejectL1(User $user, LeaveRequest $leave): bool
    {
        return $this->approveL1($user, $leave);
    }

    public function approveL2(User $user, LeaveRequest $leave): bool
    {
        return $user->hasPermission(PermissionName::LeaveApproveDirector)
            && $leave->status === 'pending'
            && $leave->approval_stage === 'level_2_review';
    }

    public function rejectL2(User $user, LeaveRequest $leave): bool
    {
        return $this->approveL2($user, $leave);
    }

    public function delete(User $user, LeaveRequest $leave): bool
    {
        return $user->hasPermission(PermissionName::LeaveDelete)
            && $leave->status === 'pending';
    }

    public function downloadAttachment(User $user, LeaveRequest $leave): bool
    {
        if ($user->hasPermission(PermissionName::LeaveView)) {
            return true;
        }

        return $user->doctor?->id === $leave->doctor_id;
    }

    public function printLetter(User $user, LeaveRequest $leave): bool
    {
        if ($leave->status !== 'disetujui') {
            return false;
        }

        if ($user->hasPermission(PermissionName::LeaveView)) {
            return true;
        }

        return $user->doctor?->id === $leave->doctor_id;
    }
}
