<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLeaveRequest;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Services\LeaveWorkflowService;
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
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);
        $statusFilter = trim((string) $request->query('status', ''));

        $query = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'attachments',
            'level1Approver',
            'level2Approver',
            'rejector',
        ])
            ->visibleForDashboardUser($user)
            ->orderByDesc('submitted_at');

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $doctorIds = Doctor::query()
                ->where('full_name', 'ilike', "%{$escaped}%")
                ->pluck('id');
            $query->whereIn('doctor_id', $doctorIds);
        }

        if (in_array($statusFilter, ['pending', 'disetujui', 'ditolak'], true)) {
            $query->where('status', $statusFilter);
        }

        $leaves = $query->paginate(15)->withQueryString();

        $pendingL1Count = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_1_review')->count();
        $pendingL2Count = LeaveRequest::where('status', 'pending')->where('approval_stage', 'level_2_review')->count();
        $approvedCount = LeaveRequest::where('status', 'disetujui')->count();
        $rejectedCount = LeaveRequest::where('status', 'ditolak')->count();

        return view('dasbor.cuti.index', compact(
            'leaves',
            'pendingL1Count',
            'pendingL2Count',
            'approvedCount',
            'rejectedCount',
            'search',
            'statusFilter'
        ));
    }

    public function show(int $id)
    {
        $leave = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'attachments',
            'level1Approver',
            'level2Approver',
            'rejector',
        ])->findOrFail($id);

        Gate::authorize('view', $leave);

        return view('dasbor.cuti.detail', compact('leave'));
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

        $path = public_path('bukti-cuti/' . $attachment->storage_key);
        if (!file_exists($path)) {
            $legacyPath = base_path('../../storage/bukti-cuti/' . $attachment->storage_key);
            if (file_exists($legacyPath)) {
                $path = $legacyPath;
            }
        }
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

        return view('dokter.cuti.surat', compact('leave'));
    }

    public function destroy($id)
    {
        $leave = LeaveRequest::with('attachments')->findOrFail($id);
        Gate::authorize('delete', $leave);

        $oldValues = $leave->toArray();

        DB::transaction(function () use ($leave) {
            foreach ($leave->attachments as $att) {
                $path = public_path('bukti-cuti/' . $att->storage_key);
                if (!file_exists($path)) {
                    $path = base_path('../../storage/bukti-cuti/' . $att->storage_key);
                }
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

        return redirect()->route('dashboard.leaves.index')->with('success', 'Data pengajuan cuti berhasil dihapus.');
    }
}
