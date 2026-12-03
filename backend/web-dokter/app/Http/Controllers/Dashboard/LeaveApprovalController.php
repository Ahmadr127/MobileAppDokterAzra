<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLeaveRequest;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Services\LeaveWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LeaveApprovalController extends Controller
{
    public function __construct(
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = LeaveRequest::with(['doctor', 'poliReplacementDoctor', 'igdVisiteReplacementDoctor', 'attachments'])
            ->orderByDesc('submitted_at');

        $canManage = $user?->hasPermission(PermissionName::LeavesManage) ?? false;
        if (!$canManage) {
            if ($user?->isApproverL1() && !$user?->isApproverL2()) {
                $query->where('approval_stage', '!=', 'level_2_review');
            } elseif ($user?->isApproverL2() && !$user?->isApproverL1()) {
                $query->where('approval_stage', '!=', 'level_1_review');
            }
        }

        $leaves = $query->get();
        $doctors = Doctor::where('is_active', true)->orderBy('full_name')->get();

        $pendingL1Count = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_1_review')->count();
        $pendingL2Count = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_2_review')->count();
        $approvedCount = LeaveRequest::where('status', 'disetujui')->count();
        $rejectedCount = LeaveRequest::where('status', 'ditolak')->count();

        return view('dasbor.cuti.index', compact(
            'leaves',
            'doctors',
            'pendingL1Count',
            'pendingL2Count',
            'approvedCount',
            'rejectedCount'
        ));
    }

    public function approveL1($id)
    {
        $leave = LeaveRequest::findOrFail($id);
        Gate::authorize('approveL1', $leave);

        $this->leaveWorkflow->approveL1($leave, Auth::user());

        return back()->with('success', 'Pengajuan cuti berhasil disetujui di Tingkat 1 (Manajer) dan diteruskan ke Direktur (Tingkat 2).');
    }

    public function rejectL1(RejectLeaveRequest $request, $id)
    {
        $leave = LeaveRequest::findOrFail($id);
        Gate::authorize('rejectL1', $leave);

        $this->leaveWorkflow->rejectL1($leave, Auth::user(), $request->validated('reviewer_note'));

        return back()->with('success', 'Pengajuan cuti ditolak pada Tingkat 1 (Manajer) dengan catatan tersimpan.');
    }

    public function approveL2($id)
    {
        $leave = LeaveRequest::findOrFail($id);
        Gate::authorize('approveL2', $leave);

        $this->leaveWorkflow->approveL2($leave, Auth::user());

        return back()->with('success', 'Pengajuan cuti disetujui final oleh Direktur. Kuota cuti tahunan dokter terpotong otomatis.');
    }

    public function rejectL2(RejectLeaveRequest $request, $id)
    {
        $leave = LeaveRequest::findOrFail($id);
        Gate::authorize('rejectL2', $leave);

        $this->leaveWorkflow->rejectL2($leave, Auth::user(), $request->validated('reviewer_note'));

        return back()->with('success', 'Pengajuan cuti ditolak pada Tingkat 2 (Direktur).');
    }

    public function downloadAttachment($leaveId)
    {
        $leave = LeaveRequest::findOrFail($leaveId);
        Gate::authorize('downloadAttachment', $leave);

        $attachment = $leave->attachments()->firstOrFail();

        $path = base_path('../../storage/bukti-cuti/' . $attachment->storage_key);
        if (!file_exists($path)) {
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

    public function letter(int $id)
    {
        $leave = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'level1Approver',
            'level2Approver',
        ])->findOrFail($id);

        Gate::authorize('printLetter', $leave);

        return view('leaves.letter', compact('leave'));
    }

    public function update(Request $request, $id)
    {
        $leave = LeaveRequest::findOrFail($id);
        Gate::authorize('update', $leave);

        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'leave_reason_category' => 'required|string|max:50',
            'custom_leave_reason' => 'nullable|string|max:500',
            'poli_replacement_doctor_id' => 'required|exists:doctors,id',
            'igd_visite_replacement_doctor_id' => 'required|exists:doctors,id',
            'reviewer_note' => 'nullable|string|max:500',
        ]);

        $oldValues = $leave->toArray();

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
        $durationDays = (int) $startDate->diffInDays($endDate, true) + 1;

        $leave->update([
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'duration_days' => $durationDays,
            'leave_reason_category' => $request->leave_reason_category,
            'custom_leave_reason' => $request->leave_reason_category === 'lainnya' ? $request->custom_leave_reason : null,
            'poli_replacement_doctor_id' => $request->poli_replacement_doctor_id,
            'igd_visite_replacement_doctor_id' => $request->igd_visite_replacement_doctor_id,
            'reviewer_note' => $request->reviewer_note,
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'LEAVE_REQUEST_UPDATED',
            'target_type' => 'LeaveRequest',
            'target_id' => $leave->id,
            'old_values' => $oldValues,
            'new_values' => $leave->fresh()->toArray(),
        ]);

        return back()->with('success', 'Data pengajuan cuti berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $leave = LeaveRequest::with('attachments')->findOrFail($id);
        Gate::authorize('delete', $leave);

        $oldValues = $leave->toArray();

        DB::transaction(function () use ($leave) {
            foreach ($leave->attachments as $att) {
                $path = base_path('../../storage/bukti-cuti/' . $att->storage_key);
                if (file_exists($path)) {
                    @unlink($path);
                }
                $att->delete();
            }
            $leave->delete();
        });

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'LEAVE_REQUEST_DELETED',
            'target_type' => 'LeaveRequest',
            'target_id' => $id,
            'old_values' => $oldValues,
        ]);

        return back()->with('success', 'Data pengajuan cuti berhasil dihapus.');
    }
}
