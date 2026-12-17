<?php

namespace App\Services;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Models\ApprovalWorkflow;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\LeaveAttachment;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class LeaveWorkflowService
{
    public function resolveWorkflowForDuration(int $durationDays): ApprovalWorkflow
    {
        $conditional = ApprovalWorkflow::with('steps')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNotNull('min_duration_days')
                    ->orWhereNotNull('max_duration_days');
            })
            ->orderBy('id')
            ->get()
            ->first(fn (ApprovalWorkflow $wf) => $wf->steps->isNotEmpty() && $wf->matchesDuration($durationDays));

        if ($conditional) {
            return $conditional;
        }

        $default = ApprovalWorkflow::with('steps')
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if ($default && $default->steps->isNotEmpty()) {
            return $default;
        }

        $fallback = ApprovalWorkflow::with('steps')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->first(fn (ApprovalWorkflow $wf) => $wf->steps->isNotEmpty());

        if (!$fallback) {
            throw new RuntimeException('Belum ada workflow approval aktif yang memiliki langkah persetujuan.');
        }

        return $fallback;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function submit(Doctor $doctor, array $validated, ?UploadedFile $attachment = null): LeaveRequest
    {
        $dateMode = $validated['date_mode'] ?? 'range';
        if ($dateMode === 'dates' && !empty($validated['selected_dates'])) {
            $leaveDates = array_values(array_unique(array_map(
                fn ($d) => Carbon::parse((string) $d)->toDateString(),
                (array) $validated['selected_dates']
            )));
            sort($leaveDates);
            $startDate = Carbon::parse($leaveDates[0]);
            $endDate = Carbon::parse($leaveDates[count($leaveDates) - 1]);
            $durationDays = count($leaveDates);
        } else {
            $leaveDates = null;
            $startDate = Carbon::parse($validated['start_date']);
            $endDate = Carbon::parse($validated['end_date']);
            $durationDays = (int) $startDate->diffInDays($endDate, true) + 1;
        }
        $workflow = $this->resolveWorkflowForDuration($durationDays);

        $ketuaKsmRole = Role::where('name', UserRole::KetuaKsm->value)->first();
        $hasChairInKsm = !$doctor->is_ksm_chair
            && !empty($doctor->ksm_name)
            && $ketuaKsmRole !== null
            && Doctor::query()
                ->where('ksm_name', $doctor->ksm_name)
                ->where('is_ksm_chair', true)
                ->where('is_active', true)
                ->exists();

        $stepsToCreate = [];
        if ($hasChairInKsm) {
            $ksmWorkflow = ApprovalWorkflow::with('steps')
                ->where('is_active', true)
                ->whereHas('steps', fn ($q) => $q->where('role_id', $ketuaKsmRole->id))
                ->orderBy('id')
                ->first();

            if ($ksmWorkflow && $ksmWorkflow->steps->isNotEmpty()) {
                $workflow = $ksmWorkflow;
                foreach ($workflow->steps as $index => $step) {
                    $stepsToCreate[] = [
                        'workflow_step_id' => $step->id,
                        'step_order' => $index + 1,
                        'step_name' => $step->name,
                        'role_id' => $step->role_id,
                    ];
                }
            } else {
                $stepsToCreate[] = [
                    'workflow_step_id' => null,
                    'step_order' => 1,
                    'step_name' => 'Ketua KSM',
                    'role_id' => $ketuaKsmRole->id,
                ];
                foreach ($workflow->steps as $index => $step) {
                    $stepsToCreate[] = [
                        'workflow_step_id' => $step->id,
                        'step_order' => $index + 2,
                        'step_name' => $step->name,
                        'role_id' => $step->role_id,
                    ];
                }
            }
        } else {
            foreach ($workflow->steps as $index => $step) {
                $stepsToCreate[] = [
                    'workflow_step_id' => $step->id,
                    'step_order' => $index + 1,
                    'step_name' => $step->name,
                    'role_id' => $step->role_id,
                ];
            }
        }

        $firstStep = $stepsToCreate[0];

        return DB::transaction(function () use ($doctor, $validated, $startDate, $endDate, $leaveDates, $durationDays, $attachment, $workflow, $stepsToCreate, $firstStep, $hasChairInKsm) {
            $leave = LeaveRequest::create([
                'doctor_id' => $doctor->id,
                'leave_reason_category' => $validated['leave_reason_category'],
                'custom_leave_reason' => $validated['custom_leave_reason'] ?? null,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'leave_dates' => $leaveDates,
                'duration_days' => $durationDays,
                'poli_replacement_doctor_id' => $validated['poli_replacement_doctor_id'] ?? null,
                'igd_replacement_doctor_id' => $validated['igd_replacement_doctor_id'] ?? null,
                'visite_replacement_doctor_id' => $validated['visite_replacement_doctor_id'] ?? null,
                'igd_visite_replacement_doctor_id' => $validated['igd_visite_replacement_doctor_id'] ?? null,
                'workflow_id' => $workflow->id,
                'status' => 'pending',
                'current_step_order' => $firstStep['step_order'],
                'submitted_at' => Carbon::now(),
            ]);

            foreach ($stepsToCreate as $stepData) {
                LeaveRequestApproval::create([
                    'leave_request_id' => $leave->id,
                    'workflow_step_id' => $stepData['workflow_step_id'],
                    'step_order' => $stepData['step_order'],
                    'step_name' => $stepData['step_name'],
                    'role_id' => $stepData['role_id'],
                    'status' => LeaveRequestApproval::STATUS_PENDING,
                ]);
            }

            if ($attachment) {
                $originalName = $attachment->getClientOriginalName();
                $mimeType = $attachment->getClientMimeType() ?: 'application/octet-stream';
                $fileSize = $attachment->getSize() ?: 0;
                $storedKey = Storage::disk('local')->putFile('bukti-cuti', $attachment);

                LeaveAttachment::create([
                    'leave_request_id' => $leave->id,
                    'file_name' => $originalName,
                    'storage_key' => $storedKey,
                    'mime_type' => $mimeType,
                    'file_size_bytes' => $fileSize,
                    'uploaded_at' => Carbon::now(),
                ]);
            }

            if ($hasChairInKsm) {
                $chairUsers = Doctor::query()
                    ->where('ksm_name', $doctor->ksm_name)
                    ->where('is_ksm_chair', true)
                    ->where('is_active', true)
                    ->whereNotNull('user_id')
                    ->pluck('user_id');

                foreach ($chairUsers as $chairUserId) {
                    Notification::create([
                        'user_id' => $chairUserId,
                        'category' => 'cuti',
                        'title' => 'Pengajuan Cuti Anggota KSM',
                        'body' => "{$doctor->full_name} ({$doctor->ksm_name}) mengajukan cuti {$durationDays} hari ({$startDate->format('d M Y')} - {$endDate->format('d M Y')}). Menunggu persetujuan Ketua KSM.",
                        'is_read' => false,
                    ]);
                }
            } else {
                $this->notifyUsersForRole(
                    $firstStep['role_id'],
                    'cuti',
                    "Pengajuan Cuti Baru ({$firstStep['step_name']})",
                    "{$doctor->full_name} mengajukan cuti {$durationDays} hari ({$startDate->format('d M Y')} - {$endDate->format('d M Y')}). Menunggu persetujuan {$firstStep['step_name']}."
                );
            }

            $replacementRolesByDoctorId = [];
            if (!empty($leave->poli_replacement_doctor_id)) {
                $replacementRolesByDoctorId[(int) $leave->poli_replacement_doctor_id][] = 'Poli';
            }
            if (!empty($leave->igd_replacement_doctor_id)) {
                $replacementRolesByDoctorId[(int) $leave->igd_replacement_doctor_id][] = 'IGD';
            }
            if (!empty($leave->visite_replacement_doctor_id)) {
                $replacementRolesByDoctorId[(int) $leave->visite_replacement_doctor_id][] = 'Visite';
            }
            if (!empty($leave->igd_visite_replacement_doctor_id) && empty($leave->igd_replacement_doctor_id) && empty($leave->visite_replacement_doctor_id)) {
                $replacementRolesByDoctorId[(int) $leave->igd_visite_replacement_doctor_id][] = 'IGD & Visite';
            }

            if (!empty($replacementRolesByDoctorId)) {
                $replacementDoctors = Doctor::query()
                    ->whereIn('id', array_keys($replacementRolesByDoctorId))
                    ->whereNotNull('user_id')
                    ->get(['id', 'user_id']);

                foreach ($replacementDoctors as $repDoc) {
                    $rolesLabel = implode(', ', $replacementRolesByDoctorId[$repDoc->id]);
                    Notification::create([
                        'user_id' => $repDoc->user_id,
                        'category' => 'cuti',
                        'title' => 'Penunjukan Dokter Pengganti Cuti',
                        'body' => "{$doctor->full_name} mengajukan cuti pada {$startDate->format('d M')} - {$endDate->format('d M Y')} ({$durationDays} hari) dan menunjuk Anda sebagai pengganti {$rolesLabel}.",
                        'is_read' => false,
                    ]);
                }
            }

            return $leave->load([
                'poliReplacementDoctor',
                'igdReplacementDoctor',
                'visiteReplacementDoctor',
                'igdVisiteReplacementDoctor',
                'attachments',
                'approvals.role',
            ]);
        });
    }

    public function approve(LeaveRequest $leave, User $actor): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $actor) {
            $locked = LeaveRequest::where('id', $leave->id)
                ->where('status', 'pending')
                ->whereNotNull('current_step_order')
                ->lockForUpdate()
                ->firstOrFail();

            $activeStep = LeaveRequestApproval::where('leave_request_id', $locked->id)
                ->where('step_order', $locked->current_step_order)
                ->where('status', LeaveRequestApproval::STATUS_PENDING)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $locked->toArray();

            $activeStep->update([
                'status' => LeaveRequestApproval::STATUS_APPROVED,
                'acted_by' => $actor->id,
                'acted_at' => Carbon::now(),
                'note' => null,
            ]);

            $nextStep = LeaveRequestApproval::where('leave_request_id', $locked->id)
                ->where('step_order', '>', $activeStep->step_order)
                ->where('status', LeaveRequestApproval::STATUS_PENDING)
                ->orderBy('step_order')
                ->first();

            $doctorName = $locked->doctor?->full_name ?? 'Dokter';

            if ($nextStep) {
                $locked->update([
                    'current_step_order' => $nextStep->step_order,
                    'reviewer_note' => null,
                ]);

                AuditLog::create([
                    'actor_user_id' => $actor->id,
                    'action' => 'LEAVE_STEP_APPROVED',
                    'target_type' => 'LeaveRequest',
                    'target_id' => $locked->id,
                    'old_values' => $oldValues,
                    'new_values' => array_merge($locked->fresh()->toArray(), [
                        'approved_step' => $activeStep->step_name,
                        'next_step' => $nextStep->step_name,
                    ]),
                ]);

                $this->notifyUsersForRole(
                    $nextStep->role_id,
                    'cuti',
                    "Pengajuan Cuti Menunggu Persetujuan ({$nextStep->step_name})",
                    "Cuti {$doctorName} ({$locked->duration_days} hari) telah disetujui {$activeStep->step_name} dan diteruskan ke {$nextStep->step_name}."
                );

                if ($locked->doctor?->user_id) {
                    Notification::create([
                        'user_id' => $locked->doctor->user_id,
                        'category' => 'cuti',
                        'title' => "Pengajuan Cuti Disetujui {$activeStep->step_name}",
                        'body' => "Pengajuan cuti Anda telah disetujui {$activeStep->step_name} dan diteruskan ke {$nextStep->step_name}.",
                        'is_read' => false,
                    ]);
                }

                return $locked->fresh(['approvals.role', 'approvals.actor']);
            }

            // Langkah terakhir disetujui -> final
            $doctor = Doctor::where('id', $locked->doctor_id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'disetujui',
                'current_step_order' => null,
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => null,
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'action' => 'LEAVE_APPROVED_FINAL',
                'target_type' => 'LeaveRequest',
                'target_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => array_merge($locked->fresh()->toArray(), [
                    'approved_step' => $activeStep->step_name,
                ]),
            ]);

            if ($doctor->user_id) {
                Notification::create([
                    'user_id' => $doctor->user_id,
                    'category' => 'cuti',
                    'title' => 'Pengajuan Cuti Disetujui Lengkap!',
                    'body' => "Pengajuan cuti ({$locked->duration_days} hari) disetujui final oleh {$activeStep->step_name}.",
                    'is_read' => false,
                ]);
            }

            if ($locked->poliReplacementDoctor?->user_id) {
                Notification::create([
                    'user_id' => $locked->poliReplacementDoctor->user_id,
                    'category' => 'cuti',
                    'title' => 'Tugas Pengganti Praktik Poli',
                    'body' => "Anda ditugaskan menggantikan praktik poli {$doctor->full_name} pada {$locked->start_date->format('d M')} - {$locked->end_date->format('d M Y')}.",
                    'is_read' => false,
                ]);
            }

            $igdDoc = $locked->effectiveIgdReplacementDoctor();
            if ($igdDoc?->user_id) {
                Notification::create([
                    'user_id' => $igdDoc->user_id,
                    'category' => 'cuti',
                    'title' => 'Tugas Pengganti Jaga IGD',
                    'body' => "Anda ditugaskan menggantikan jaga IGD {$doctor->full_name} pada {$locked->start_date->format('d M')} - {$locked->end_date->format('d M Y')}.",
                    'is_read' => false,
                ]);
            }

            $visiteDoc = $locked->effectiveVisiteReplacementDoctor();
            if ($visiteDoc?->user_id) {
                Notification::create([
                    'user_id' => $visiteDoc->user_id,
                    'category' => 'cuti',
                    'title' => 'Tugas Pengganti Visite Pasien',
                    'body' => "Anda ditugaskan menggantikan visite pasien {$doctor->full_name} pada {$locked->start_date->format('d M')} - {$locked->end_date->format('d M Y')}.",
                    'is_read' => false,
                ]);
            }

            return $locked->fresh(['approvals.role', 'approvals.actor']);
        });
    }

    public function reject(LeaveRequest $leave, User $actor, string $note): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $actor, $note) {
            $locked = LeaveRequest::where('id', $leave->id)
                ->where('status', 'pending')
                ->whereNotNull('current_step_order')
                ->lockForUpdate()
                ->firstOrFail();

            $activeStep = LeaveRequestApproval::where('leave_request_id', $locked->id)
                ->where('step_order', $locked->current_step_order)
                ->where('status', LeaveRequestApproval::STATUS_PENDING)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $locked->toArray();

            $activeStep->update([
                'status' => LeaveRequestApproval::STATUS_REJECTED,
                'acted_by' => $actor->id,
                'acted_at' => Carbon::now(),
                'note' => $note,
            ]);

            // Tandai langkah berikutnya sebagai skipped agar tidak perlu diproses
            LeaveRequestApproval::where('leave_request_id', $locked->id)
                ->where('step_order', '>', $activeStep->step_order)
                ->where('status', LeaveRequestApproval::STATUS_PENDING)
                ->update(['status' => LeaveRequestApproval::STATUS_SKIPPED]);

            $locked->update([
                'status' => 'ditolak',
                'current_step_order' => null,
                'rejected_by' => $actor->id,
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => $note,
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'action' => 'LEAVE_STEP_REJECTED',
                'target_type' => 'LeaveRequest',
                'target_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => array_merge($locked->fresh()->toArray(), [
                    'rejected_step' => $activeStep->step_name,
                ]),
            ]);

            if ($locked->doctor?->user_id) {
                Notification::create([
                    'user_id' => $locked->doctor->user_id,
                    'category' => 'cuti',
                    'title' => "Pengajuan Cuti Ditolak ({$activeStep->step_name})",
                    'body' => "Pengajuan cuti Anda ditolak oleh {$activeStep->step_name}. Catatan: {$note}",
                    'is_read' => false,
                ]);
            }

            return $locked->fresh(['approvals.role', 'approvals.actor']);
        });
    }

    private function notifyUsersForRole(int $roleId, string $category, string $title, string $body): void
    {
        $userIds = User::query()
            ->whereHas('roles', fn ($q) => $q->where('roles.id', $roleId))
            ->whereHas('roles.permissions', fn ($q) => $q->where('permissions.name', PermissionName::LeaveApprove->value))
            ->pluck('id')
            ->unique();

        foreach ($userIds as $userId) {
            Notification::create([
                'user_id' => $userId,
                'category' => $category,
                'title' => $title,
                'body' => $body,
                'is_read' => false,
            ]);
        }
    }
}
