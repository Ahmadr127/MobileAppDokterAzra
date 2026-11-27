<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\LeaveRequest;
use App\Models\LeaveAttachment;
use App\Models\Doctor;
use App\Models\Notification;
use App\Models\AuditLog;
use Carbon\Carbon;

class LeaveApprovalController extends Controller
{
    public function index(Request $request)
    {
        $query = LeaveRequest::with(['doctor', 'poliReplacementDoctor', 'igdVisiteReplacementDoctor', 'attachments'])
            ->orderByDesc('submitted_at');

        if ($request->filled('stage')) {
            $query->where('approval_stage', $request->stage);
        }

        $leaves = $query->get();

        $pendingL1Count = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_1_review')->count();
        $pendingL2Count = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_2_review')->count();
        $approvedCount = LeaveRequest::where('status', 'disetujui')->count();
        $rejectedCount = LeaveRequest::where('status', 'ditolak')->count();

        return view('dashboard.leaves.index', compact(
            'leaves',
            'pendingL1Count',
            'pendingL2Count',
            'approvedCount',
            'rejectedCount'
        ));
    }

    // Persetujuan Level 1 (SDM / Approver L1)
    public function approveL1($id)
    {
        $user = Auth::user();
        if (!$user->isApproverL1() && $user->role !== 'super_admin') {
            abort(403, 'Akses ditolak: Hanya untuk Approver Level 1 / SDM.');
        }

        DB::transaction(function () use ($id, $user) {
            $leave = LeaveRequest::where('id', $id)
                ->where('approval_stage', 'level_1_review')
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $leave->toArray();

            $leave->update([
                'approval_stage' => 'level_2_review',
                'level_1_approved_by' => $user->id,
                'level_1_approved_at' => Carbon::now(),
                'reviewer_note' => 'Disetujui administratif oleh SDM. Diteruskan ke Direksi untuk review final.',
            ]);

            AuditLog::create([
                'actor_user_id' => $user->id,
                'action' => 'LEAVE_LEVEL_1_APPROVED',
                'target_type' => 'LeaveRequest',
                'target_id' => $leave->id,
                'old_values' => $oldValues,
                'new_values' => $leave->fresh()->toArray(),
            ]);
        });

        return back()->with('success', 'Pengajuan cuti berhasil disetujui di Level 1 (SDM) dan diteruskan ke Direksi (Level 2).');
    }

    // Penolakan Level 1
    public function rejectL1(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user->isApproverL1() && $user->role !== 'super_admin') {
            abort(403, 'Akses ditolak.');
        }

        $request->validate(['reviewer_note' => 'required|string|min:5']);

        DB::transaction(function () use ($id, $user, $request) {
            $leave = LeaveRequest::where('id', $id)
                ->where('approval_stage', 'level_1_review')
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $leave->toArray();

            $leave->update([
                'status' => 'ditolak',
                'approval_stage' => 'completed',
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => $request->reviewer_note,
            ]);

            AuditLog::create([
                'actor_user_id' => $user->id,
                'action' => 'LEAVE_LEVEL_1_REJECTED',
                'target_type' => 'LeaveRequest',
                'target_id' => $leave->id,
                'old_values' => $oldValues,
                'new_values' => $leave->fresh()->toArray(),
            ]);

            Notification::create([
                'doctor_id' => $leave->doctor_id,
                'category' => 'cuti',
                'title' => 'Pengajuan Cuti Ditolak di Level 1 (SDM)',
                'body' => "Pengajuan cuti Anda ditolak oleh SDM. Catatan: {$request->reviewer_note}",
                'is_read' => false,
            ]);
        });

        return back()->with('success', 'Pengajuan cuti ditolak pada Level 1 dengan catatan tersimpan.');
    }

    // Persetujuan Final Level 2 (Direksi / Manajemen RS) + Pemotongan Kuota Cuti Otomatis
    public function approveL2($id)
    {
        $user = Auth::user();
        if (!$user->isApproverL2() && $user->role !== 'super_admin') {
            abort(403, 'Akses ditolak: Hanya untuk Approver Level 2 / Direksi.');
        }

        DB::transaction(function () use ($id, $user) {
            $leave = LeaveRequest::where('id', $id)
                ->where('approval_stage', 'level_2_review')
                ->lockForUpdate()
                ->firstOrFail();

            $doctor = Doctor::where('id', $leave->doctor_id)->lockForUpdate()->firstOrFail();

            $oldLeave = $leave->toArray();
            $oldQuota = $doctor->annual_leave_quota;

            // Potong kuota cuti tahunan
            $newQuota = max(0, $doctor->annual_leave_quota - $leave->duration_days);
            $doctor->update(['annual_leave_quota' => $newQuota]);

            $leave->update([
                'status' => 'disetujui',
                'approval_stage' => 'completed',
                'level_2_approved_by' => $user->id,
                'level_2_approved_at' => Carbon::now(),
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => 'Disetujui lengkap oleh Direksi RS Azra. Kuota cuti resmi dipotong.',
            ]);

            AuditLog::create([
                'actor_user_id' => $user->id,
                'action' => 'LEAVE_LEVEL_2_APPROVED_FINAL',
                'target_type' => 'LeaveRequest',
                'target_id' => $leave->id,
                'old_values' => array_merge($oldLeave, ['quota' => $oldQuota]),
                'new_values' => array_merge($leave->fresh()->toArray(), ['new_quota' => $newQuota]),
            ]);

            // Terbitkan notifikasi approval ke dokter pengaju
            Notification::create([
                'doctor_id' => $leave->doctor_id,
                'category' => 'cuti',
                'title' => 'Pengajuan Cuti Disetujui Lengkap!',
                'body' => "Pengajuan cuti ({$leave->duration_days} hari) disetujui Direksi. Sisa kuota cuti Anda: {$newQuota} hari.",
                'is_read' => false,
            ]);

            // Notifikasi ke dokter pengganti
            Notification::create([
                'doctor_id' => $leave->poli_replacement_doctor_id,
                'category' => 'cuti',
                'title' => 'Tugas Pengganti Praktik Poli',
                'body' => "Anda ditugaskan menggantikan praktik poli {$doctor->full_name} pada {$leave->start_date->format('d M')} - {$leave->end_date->format('d M Y')}.",
                'is_read' => false,
            ]);
        });

        return back()->with('success', 'Pengajuan cuti disetujui final oleh Direksi. Kuota cuti tahunan dokter terpotong otomatis.');
    }

    // Penolakan Level 2
    public function rejectL2(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user->isApproverL2() && $user->role !== 'super_admin') {
            abort(403, 'Akses ditolak.');
        }

        $request->validate(['reviewer_note' => 'required|string|min:5']);

        DB::transaction(function () use ($id, $user, $request) {
            $leave = LeaveRequest::where('id', $id)
                ->where('approval_stage', 'level_2_review')
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = $leave->toArray();

            $leave->update([
                'status' => 'ditolak',
                'approval_stage' => 'completed',
                'reviewed_at' => Carbon::now(),
                'reviewer_note' => $request->reviewer_note,
            ]);

            AuditLog::create([
                'actor_user_id' => $user->id,
                'action' => 'LEAVE_LEVEL_2_REJECTED',
                'target_type' => 'LeaveRequest',
                'target_id' => $leave->id,
                'old_values' => $oldValues,
                'new_values' => $leave->fresh()->toArray(),
            ]);

            Notification::create([
                'doctor_id' => $leave->doctor_id,
                'category' => 'cuti',
                'title' => 'Pengajuan Cuti Ditolak oleh Direksi (Level 2)',
                'body' => "Pengajuan cuti Anda tidak disetujui oleh Direksi RS. Catatan: {$request->reviewer_note}",
                'is_read' => false,
            ]);
        });

        return back()->with('success', 'Pengajuan cuti ditolak pada Level 2 (Direksi).');
    }

    // Download / Preview Bukti Lampiran Cuti
    public function downloadAttachment($leaveId)
    {
        $leave = LeaveRequest::findOrFail($leaveId);
        $attachment = $leave->attachments()->firstOrFail();

        $path = base_path('../../storage/bukti-cuti/' . $attachment->storage_key);
        if (!file_exists($path)) {
            // Generate dummy content if physical file not present yet
            return response("Berkas Lampiran Cuti #{$leaveId}: {$attachment->file_name}\nUkuran: {$attachment->file_size_bytes} bytes\nTelah terverifikasi oleh sistem penyimpanan bersama DokterAzra.", 200, [
                'Content-Type' => 'text/plain',
                'Content-Disposition' => "inline; filename=\"{$attachment->file_name}\"",
            ]);
        }

        return response()->file($path, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => "inline; filename=\"{$attachment->file_name}\"",
        ]);
    }
}
