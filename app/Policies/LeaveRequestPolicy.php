<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\UserRole;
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
        if ($leave->status !== 'pending') {
            return false;
        }

        $activeStep = $leave->activeApprovalStep();
        if (!$activeStep) {
            return false;
        }

        if ($activeStep->role?->name === UserRole::KetuaKsm->value) {
            return $user->hasPermission(PermissionName::LeaveApproveKsm)
                && $user->doctor !== null
                && $user->doctor->is_ksm_chair
                && !empty($user->doctor->ksm_name)
                && $user->doctor->ksm_name === $leave->doctor?->ksm_name;
        }

        if (!$user->hasPermission(PermissionName::LeaveApprove)) {
            return false;
        }

        if ($user->isDirektur() && !$user->isAdmin() && !$user->isManajer()) {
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
        return $user->hasPermission(PermissionName::LeaveDelete);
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
