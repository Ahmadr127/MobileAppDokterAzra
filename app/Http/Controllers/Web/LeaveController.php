<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectLeaveRequest;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use App\Services\LeaveWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    public function index(Request $request)
    {
        $doctor = $request->user()->requireDoctor();
        $query = LeaveRequest::with([
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'approvals.role',
            'approvals.actor',
        ])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $leaves = $query->get();
        $usedLeaveDays = $doctor->usedLeaveDays();
        $allDoctorLeaves = LeaveRequest::where('doctor_id', $doctor->id)->get(['status']);
        $filterCounts = [
            'all' => $allDoctorLeaves->count(),
            'pending' => $allDoctorLeaves->where('status', 'pending')->count(),
            'disetujui' => $allDoctorLeaves->where('status', 'disetujui')->count(),
            'ditolak' => $allDoctorLeaves->where('status', 'ditolak')->count(),
            'dibatalkan' => $allDoctorLeaves->where('status', 'dibatalkan')->count(),
        ];

        return view('dokter.cuti.index', compact('leaves', 'usedLeaveDays', 'doctor', 'filterCounts'));
    }

    public function create(Request $request)
    {
        $doctor = $request->user()->requireDoctor();
        $usedLeaveDays = $doctor->usedLeaveDays();
        $oldPoliDoctor = old('poli_replacement_doctor_id')
            ? Doctor::where('is_active', true)->where('id', '!=', $doctor->id)->find((int) old('poli_replacement_doctor_id'), ['id', 'full_name', 'specialty'])
            : null;
        $oldIgdDoctor = old('igd_replacement_doctor_id')
            ? Doctor::where('is_active', true)->where('id', '!=', $doctor->id)->find((int) old('igd_replacement_doctor_id'), ['id', 'full_name', 'specialty'])
            : null;
        $oldVisiteDoctor = old('visite_replacement_doctor_id')
            ? Doctor::where('is_active', true)->where('id', '!=', $doctor->id)->find((int) old('visite_replacement_doctor_id'), ['id', 'full_name', 'specialty'])
            : null;

        $ownBlockedRanges = LeaveRequest::query()
            ->where('doctor_id', $doctor->id)
            ->whereIn('status', ['pending', 'disetujui'])
            ->whereDate('end_date', '>=', Carbon::today()->toDateString())
            ->orderBy('start_date')
            ->get(['start_date', 'end_date', 'status'])
            ->map(fn (LeaveRequest $l) => [
                'start' => $l->start_date->toDateString(),
                'end' => $l->end_date->toDateString(),
                'label' => $l->start_date->format('d M Y') === $l->end_date->format('d M Y')
                    ? $l->start_date->format('d M Y')
                    : $l->start_date->format('d M Y') . ' - ' . $l->end_date->format('d M Y'),
                'status' => $l->status === 'disetujui' ? 'Disetujui' : 'Proses',
            ]);

        $replacementBlockedRanges = LeaveRequest::with('doctor:id,full_name')
            ->where('status', 'disetujui')
            ->where('doctor_id', '!=', $doctor->id)
            ->whereDate('end_date', '>=', Carbon::today()->toDateString())
            ->where(function ($q) use ($doctor) {
                $q->where('poli_replacement_doctor_id', $doctor->id)
                    ->orWhere('igd_replacement_doctor_id', $doctor->id)
                    ->orWhere('visite_replacement_doctor_id', $doctor->id)
                    ->orWhere('igd_visite_replacement_doctor_id', $doctor->id);
            })
            ->orderBy('start_date')
            ->get(['id', 'doctor_id', 'start_date', 'end_date', 'status'])
            ->map(fn (LeaveRequest $l) => [
                'start' => $l->start_date->toDateString(),
                'end' => $l->end_date->toDateString(),
                'label' => $l->start_date->format('d M Y') === $l->end_date->format('d M Y')
                    ? $l->start_date->format('d M Y')
                    : $l->start_date->format('d M Y') . ' - ' . $l->end_date->format('d M Y'),
                'status' => 'Pengganti ' . ($l->doctor?->full_name ?? 'Dokter'),
            ]);

        $blockedLeaveRanges = $ownBlockedRanges->concat($replacementBlockedRanges)->values();

        return view('dokter.cuti.ajukan', compact(
            'doctor',
            'usedLeaveDays',
            'oldPoliDoctor',
            'oldIgdDoctor',
            'oldVisiteDoctor',
            'blockedLeaveRanges'
        ));
    }

    public function searchReplacementDoctors(Request $request)
    {
        $doctor = $request->user()->requireDoctor();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $perPage = min(max((int) $request->query('per_page', 15), 5), 30);

        $query = Doctor::query()
            ->where('is_active', true)
            ->where('id', '!=', $doctor->id)
            ->when(!empty($doctor->ksm_name), fn ($q) => $q->where('ksm_name', $doctor->ksm_name))
            ->orderBy('full_name');

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(specialty) LIKE ?', ["%{$escaped}%"]);
            });
        }

        $paginator = $query->paginate($perPage, ['id', 'full_name', 'specialty']);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Doctor $d) => [
                'id' => $d->id,
                'full_name' => $d->full_name,
                'specialty' => $d->specialty,
            ])->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function store(StoreLeaveRequest $request)
    {
        $doctor = $request->user()->requireDoctor();

        $this->leaveWorkflow->submit(
            $doctor,
            $request->validated(),
            $request->file('attachment')
        );

        return redirect()->route('leaves.index')->with('success', 'Pengajuan cuti berhasil dikirim dan masuk antrean persetujuan.');
    }

    public function cancel(Request $request, int $id)
    {
        $leave = LeaveRequest::with('approvals')->findOrFail($id);
        Gate::authorize('cancel', $leave);

        $validated = $request->validate([
            'cancel_reason' => 'required|string|min:5|max:500',
        ], [
            'cancel_reason.required' => 'Alasan pembatalan cuti wajib diisi.',
            'cancel_reason.min' => 'Alasan pembatalan cuti minimal 5 karakter.',
            'cancel_reason.max' => 'Alasan pembatalan cuti maksimal 500 karakter.',
        ]);

        DB::transaction(function () use ($leave, $request, $validated) {
            $oldValues = $leave->toArray();

            $leave->update([
                'status' => 'dibatalkan',
                'current_step_order' => null,
                'reviewer_note' => trim($validated['cancel_reason']),
                'reviewed_at' => Carbon::now(),
            ]);

            $leave->approvals()
                ->where('status', LeaveRequestApproval::STATUS_PENDING)
                ->update(['status' => LeaveRequestApproval::STATUS_SKIPPED]);

            AuditLog::create([
                'actor_user_id' => $request->user()->id,
                'action' => 'LEAVE_CANCELLED_BY_DOCTOR',
                'target_type' => 'LeaveRequest',
                'target_id' => $leave->id,
                'old_values' => $oldValues,
                'new_values' => $leave->fresh()->toArray(),
            ]);
        });

        return redirect()->route('leaves.index')->with('success', 'Pengajuan cuti berhasil dibatalkan.');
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

    public function approveByKsm(int $id)
    {
        $leave = LeaveRequest::with(['doctor', 'approvals.role'])->findOrFail($id);
        Gate::authorize('approve', $leave);

        $this->leaveWorkflow->approve($leave, Auth::user());

        return redirect()->route('home')->with('success', 'Pengajuan cuti anggota KSM disetujui dan diteruskan ke tahap berikutnya.');
    }

    public function rejectByKsm(RejectLeaveRequest $request, int $id)
    {
        $leave = LeaveRequest::with(['doctor', 'approvals.role'])->findOrFail($id);
        Gate::authorize('reject', $leave);

        $this->leaveWorkflow->reject($leave, Auth::user(), $request->validated()['reviewer_note']);

        return redirect()->route('home')->with('success', 'Pengajuan cuti anggota KSM telah ditolak.');
    }
}
