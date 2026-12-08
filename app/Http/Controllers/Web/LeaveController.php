<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Services\LeaveWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    public function index(Request $request)
    {
        $doctor = $request->user()->requireDoctor();
        $query = LeaveRequest::with(['poliReplacementDoctor', 'igdVisiteReplacementDoctor', 'approvals.role', 'approvals.actor'])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $leaves = $query->get();
        $quota = $doctor->annual_leave_quota;

        return view('dokter.cuti.index', compact('leaves', 'quota', 'doctor'));
    }

    public function create(Request $request)
    {
        $doctor = $request->user()->requireDoctor();
        $replacementDoctors = Doctor::where('is_active', true)
            ->where('id', '!=', $doctor->id)
            ->get();

        return view('dokter.cuti.ajukan', compact('doctor', 'replacementDoctors'));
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

    public function letter(int $id)
    {
        $leave = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'workflow',
            'approvals.role',
            'approvals.actor',
        ])->findOrFail($id);

        Gate::authorize('printLetter', $leave);

        return view('dokter.cuti.surat', compact('leave'));
    }
}
