<?php

namespace App\Services;

use App\Enums\PermissionName;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\LeaveAttachment;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class LeaveWorkflowService
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function submit(Doctor $doctor, array $validated, ?UploadedFile $attachment = null): LeaveRequest
    {
        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);
        $durationDays = (int) $startDate->diffInDays($endDate, true) + 1;

        return DB::transaction(function () use ($doctor, $validated, $startDate, $endDate, $durationDays, $attachment) {
            $leave = LeaveRequest::create([
                'doctor_id' => $doctor->id,
                'leave_reason_category' => $validated['leave_reason_category'],
                'custom_leave_reason' => $validated['custom_leave_reason'] ?? null,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'duration_days' => $durationDays,
                'poli_replacement_doctor_id' => $validated['poli_replacement_doctor_id'],
                'igd_visite_replacement_doctor_id' => $validated['igd_visite_replacement_doctor_id'],
                'status' => 'pending',
                'approval_stage' => 'level_1_review',
                'submitted_at' => Carbon::now(),
            ]);

            if ($attachment) {
                $originalName = $attachment->getClientOriginalName();
                $mimeType = $attachment->getClientMimeType() ?: 'application/octet-stream';
                $fileSize = $attachment->getSize() ?: 0;

                $filename = time() . '_' . $originalName;
                $storagePath = base_path('../../storage/bukti-cuti');
                if (!file_exists($storagePath)) {
                    @mkdir($storagePath, 0777, true);
                }
                $attachment->move($storagePath, $filename);

                LeaveAttachment::create([
                    'leave_request_id' => $leave->id,
                    'file_name' => $originalName,
                    'storage_key' => $filename,
                    'mime_type' => $mimeType,
                    'file_size_bytes' => $fileSize,
                    'uploaded_at' => Carbon::now(),
                ]);
            }

            $this->notifyUsersWithPermission(
                PermissionName::LeaveApproveManager,
                'cuti',
                'Pengajuan Cuti Baru (Tingkat 1)',
                "{$doctor->full_name} mengajukan cuti {$durationDays} hari ({$startDate->format('d M Y')} - {$endDate->format('d M Y')}). Menunggu tinjauan Manajer."
            );

            $this->notifyUsersWithPermission(
                PermissionName::LeaveApproveDirector,
                'cuti',
                'Pengajuan Cuti Baru Masuk',
                "{$doctor->full_name} mengajukan cuti {$durationDays} hari ({$startDate->format('d M Y')} - {$endDate->format('d M Y')}). Menunggu persetujuan Manajer terlebih dahulu."
            );

            return $leave->load(['poliReplacementDoctor', 'igdVisiteReplacementDoctor', 'attachments']);
        });
    }

    public function approveL1(LeaveRequest $leave, User $actor): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $actor) {
            $locked = LeaveRequest::where('id', $leave->id)
                ->where('status', 'pending')
                ->where('approval_stage', 'level_1_review')
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $locked->toArray();

            $locked->update([
                'approval_stage' => 'level_2_review',
                'level_1_approved_by' => $actor->id,
                'level_1_approved_at' => Carbon::now(),
                'reviewer_note' => null,
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'action' => 'LEAVE_LEVEL_1_APPROVED',
                'target_type' => 'LeaveRequest',
                'target_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => $locked->fresh()->toArray(),
            ]);

            $doctorName = $locked->doctor?->full_name ?? 'Dokter';
            $this->notifyUsersWithPermission(
                PermissionName::LeaveApproveDirector,
                'cuti',
                'Pengajuan Cuti Menunggu Persetujuan Final (L2)',
                "Cuti {$doctorName} ({$locked->duration_days} hari) telah disetujui Manajer dan menunggu persetujuan final Direktur."
            );

            if ($locked->doctor?->user_id) {
                Notification::create([
                    'user_id' => $locked->doctor->user_id,
                    'category' => 'cuti',
                    'title' => 'Pengajuan Cuti Disetujui Manajer (L1)',
                    'body' => 'Pengajuan cuti Anda telah disetujui di Tingkat 1 (Manajer) dan diteruskan ke Direktur untuk persetujuan final.',
                    'is_read' => false,
                ]);
            }

            return $locked->fresh();
        });
    }

    public function rejectL1(LeaveRequest $leave, User $actor, string $note): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $actor, $note) {
            $locked = LeaveRequest::where('id', $leave->id)
                ->where('status', 'pending')
                ->where('approval_stage', 'level_1_review')
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $locked->toArray();

            $locked->update([
                'status' => 'ditolak',
                'approval_stage' => 'completed',
                'rejected_by' => $actor->id,
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => $note,
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'action' => 'LEAVE_LEVEL_1_REJECTED',
                'target_type' => 'LeaveRequest',
                'target_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => $locked->fresh()->toArray(),
            ]);

            if ($locked->doctor?->user_id) {
                Notification::create([
                    'user_id' => $locked->doctor->user_id,
                    'category' => 'cuti',
                    'title' => 'Pengajuan Cuti Ditolak di Tingkat 1 (Manajer)',
                    'body' => "Pengajuan cuti Anda ditolak oleh Manajer. Catatan: {$note}",
                    'is_read' => false,
                ]);
            }

            return $locked->fresh();
        });
    }

    public function approveL2(LeaveRequest $leave, User $actor): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $actor) {
            $locked = LeaveRequest::where('id', $leave->id)
                ->where('status', 'pending')
                ->where('approval_stage', 'level_2_review')
                ->lockForUpdate()
                ->firstOrFail();

            $doctor = Doctor::where('id', $locked->doctor_id)->lockForUpdate()->firstOrFail();

            $oldLeave = $locked->toArray();
            $oldQuota = $doctor->annual_leave_quota;

            $newQuota = max(0, $doctor->annual_leave_quota - $locked->duration_days);
            $doctor->update(['annual_leave_quota' => $newQuota]);

            $locked->update([
                'status' => 'disetujui',
                'approval_stage' => 'completed',
                'level_2_approved_by' => $actor->id,
                'level_2_approved_at' => Carbon::now(),
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => null,
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'action' => 'LEAVE_LEVEL_2_APPROVED_FINAL',
                'target_type' => 'LeaveRequest',
                'target_id' => $locked->id,
                'old_values' => array_merge($oldLeave, ['quota' => $oldQuota]),
                'new_values' => array_merge($locked->fresh()->toArray(), ['new_quota' => $newQuota]),
            ]);

            Notification::create([
                'user_id' => $doctor->user_id,
                'category' => 'cuti',
                'title' => 'Pengajuan Cuti Disetujui Lengkap!',
                'body' => "Pengajuan cuti ({$locked->duration_days} hari) disetujui Direktur. Sisa kuota cuti Anda: {$newQuota} hari.",
                'is_read' => false,
            ]);

            if ($locked->poliReplacementDoctor?->user_id) {
                Notification::create([
                    'user_id' => $locked->poliReplacementDoctor->user_id,
                    'category' => 'cuti',
                    'title' => 'Tugas Pengganti Praktik Poli',
                    'body' => "Anda ditugaskan menggantikan praktik poli {$doctor->full_name} pada {$locked->start_date->format('d M')} - {$locked->end_date->format('d M Y')}.",
                    'is_read' => false,
                ]);
            }

            return $locked->fresh();
        });
    }

    public function rejectL2(LeaveRequest $leave, User $actor, string $note): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $actor, $note) {
            $locked = LeaveRequest::where('id', $leave->id)
                ->where('status', 'pending')
                ->where('approval_stage', 'level_2_review')
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $locked->toArray();

            $locked->update([
                'status' => 'ditolak',
                'approval_stage' => 'completed',
                'rejected_by' => $actor->id,
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => $note,
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'action' => 'LEAVE_LEVEL_2_REJECTED',
                'target_type' => 'LeaveRequest',
                'target_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => $locked->fresh()->toArray(),
            ]);

            if ($locked->doctor?->user_id) {
                Notification::create([
                    'user_id' => $locked->doctor->user_id,
                    'category' => 'cuti',
                    'title' => 'Pengajuan Cuti Ditolak oleh Direktur (Tingkat 2)',
                    'body' => "Pengajuan cuti Anda tidak disetujui oleh Direktur RS. Catatan: {$note}",
                    'is_read' => false,
                ]);
            }

            return $locked->fresh();
        });
    }

    private function notifyUsersWithPermission(PermissionName $permission, string $category, string $title, string $body): void
    {
        $userIds = User::query()
            ->whereHas('roles.permissions', fn ($q) => $q->where('permissions.name', $permission->value))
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
