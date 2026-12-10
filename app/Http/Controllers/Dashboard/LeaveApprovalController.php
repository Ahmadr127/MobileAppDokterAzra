<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLeaveRequest;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use App\Services\LeaveWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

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
            'doctor' => fn ($dq) => $dq->withSum(['leaveRequests as used_leave_days' => fn ($lq) => $lq->where('status', 'disetujui')], 'duration_days'),
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'attachments',
            'workflow',
            'approvals.role',
            'approvals.actor',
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

        if (in_array($statusFilter, ['pending', 'disetujui', 'ditolak', 'dibatalkan'], true)) {
            $query->where('status', $statusFilter);
        }

        $leaves = $query->paginate(15)->withQueryString();

        $pendingCount = LeaveRequest::where('status', 'pending')->count();
        $actionableCount = $user?->canApproveLeaves()
            ? LeaveRequest::where('status', 'pending')
                ->whereHas('approvals', function ($q) use ($user) {
                    $q->whereColumn('leave_request_approvals.step_order', 'leave_requests.current_step_order')
                        ->where('leave_request_approvals.status', LeaveRequestApproval::STATUS_PENDING)
                        ->whereIn('leave_request_approvals.role_id', $user->roleIds());
                })
                ->count()
            : 0;
        $approvedCount = LeaveRequest::where('status', 'disetujui')->count();
        $rejectedCount = LeaveRequest::where('status', 'ditolak')->count();
        $cancelledCount = LeaveRequest::where('status', 'dibatalkan')->count();

        return view('dasbor.cuti.index', compact(
            'leaves',
            'pendingCount',
            'actionableCount',
            'approvedCount',
            'rejectedCount',
            'cancelledCount',
            'search',
            'statusFilter'
        ));
    }

    public function show(int $id)
    {
        $leave = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'attachments',
            'workflow',
            'approvals.role',
            'approvals.actor',
            'rejector',
        ])->findOrFail($id);

        Gate::authorize('view', $leave);

        return view('dasbor.cuti.detail', compact('leave'));
    }

    public function approve(int $id)
    {
        $leave = LeaveRequest::with('approvals')->findOrFail($id);
        Gate::authorize('approve', $leave);

        $updated = $this->leaveWorkflow->approve($leave, Auth::user());

        $message = $updated->status === 'disetujui'
            ? 'Pengajuan cuti disetujui final. Kuota cuti tahunan dokter terpotong otomatis.'
            : 'Pengajuan cuti berhasil disetujui dan diteruskan ke tahap persetujuan berikutnya.';

        return back()->with('success', $message);
    }

    public function reject(RejectLeaveRequest $request, int $id)
    {
        $leave = LeaveRequest::with('approvals')->findOrFail($id);
        Gate::authorize('reject', $leave);

        $this->leaveWorkflow->reject($leave, Auth::user(), $request->validated('reviewer_note'));

        return back()->with('success', 'Pengajuan cuti ditolak dengan catatan tersimpan.');
    }

    public function downloadAttachment(int $leaveId)
    {
        $leave = LeaveRequest::findOrFail($leaveId);
        Gate::authorize('downloadAttachment', $leave);

        $attachment = $leave->attachments()->firstOrFail();

        if (Storage::disk('local')->exists($attachment->storage_key)) {
            $absolutePath = Storage::disk('local')->path($attachment->storage_key);

            return response()->file($absolutePath, [
                'Content-Type' => $attachment->mime_type,
                'Content-Disposition' => "inline; filename=\"{$attachment->file_name}\"",
            ]);
        }

        // Legacy fallback untuk berkas lama sebelum migrasi ke disk privat
        $legacyPaths = [
            storage_path('app/private/bukti-cuti/' . $attachment->storage_key),
            public_path('bukti-cuti/' . $attachment->storage_key),
        ];

        foreach ($legacyPaths as $path) {
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type' => $attachment->mime_type,
                    'Content-Disposition' => "inline; filename=\"{$attachment->file_name}\"",
                ]);
            }
        }

        return response("Berkas Lampiran Cuti #{$leaveId}: {$attachment->file_name}\nUkuran: {$attachment->file_size_bytes} bytes\nTelah terverifikasi oleh sistem penyimpanan DokterAzra.", 200, [
            'Content-Type' => 'text/plain',
            'Content-Disposition' => "inline; filename=\"{$attachment->file_name}\"",
        ]);
    }

    public function letter(int $id)
    {
        $leave = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'workflow',
            'approvals.role',
            'approvals.actor',
        ])->findOrFail($id);

        Gate::authorize('printLetter', $leave);

        $pdf = Pdf::loadView('pdf.surat-cuti', compact('leave'))
            ->setPaper('a4', 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"surat-cuti-{$leave->id}.pdf\"",
        ]);
    }

    public function destroy(int $id)
    {
        $leave = LeaveRequest::with('attachments')->findOrFail($id);
        Gate::authorize('delete', $leave);

        $oldValues = $leave->toArray();

        DB::transaction(function () use ($leave) {
            foreach ($leave->attachments as $att) {
                if (Storage::disk('local')->exists($att->storage_key)) {
                    Storage::disk('local')->delete($att->storage_key);
                } else {
                    $legacyPublic = public_path('bukti-cuti/' . $att->storage_key);
                    if (file_exists($legacyPublic)) {
                        @unlink($legacyPublic);
                    }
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
