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

    public function approve(User $user, LeaveRequest $leave): bool
    {
        if (!$user->hasPermission(PermissionName::LeaveApprove) || $leave->status !== 'pending') {
            return false;
        }

        $activeStep = $leave->activeApprovalStep();
        if (!$activeStep) {
            return false;
        }

        return in_array((int) $activeStep->role_id, $user->roleIds(), true);
    }

    public function reject(User $user, LeaveRequest $leave): bool
    {
        return $this->approve($user, $leave);
    }

    public function delete(User $user, LeaveRequest $leave): bool
    {
        return $user->hasPermission(PermissionName::LeaveDelete)
            && $leave->status === 'pending';
    }

    public function cancel(User $user, LeaveRequest $leave): bool
    {
        return $user->doctor?->id === $leave->doctor_id
            && $leave->canBeCancelledByDoctor();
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
