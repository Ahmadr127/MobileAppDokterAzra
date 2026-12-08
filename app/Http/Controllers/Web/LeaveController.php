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
        $oldPoliDoctor = old('poli_replacement_doctor_id')
            ? Doctor::where('is_active', true)->where('id', '!=', $doctor->id)->find((int) old('poli_replacement_doctor_id'), ['id', 'full_name', 'specialty'])
            : null;
        $oldIgdDoctor = old('igd_visite_replacement_doctor_id')
            ? Doctor::where('is_active', true)->where('id', '!=', $doctor->id)->find((int) old('igd_visite_replacement_doctor_id'), ['id', 'full_name', 'specialty'])
            : null;

        return view('dokter.cuti.ajukan', compact('doctor', 'oldPoliDoctor', 'oldIgdDoctor'));
    }

    public function searchReplacementDoctors(Request $request)
    {
        $doctor = $request->user()->requireDoctor();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $perPage = min(max((int) $request->query('per_page', 15), 5), 30);

        $query = Doctor::query()
            ->where('is_active', true)
            ->where('id', '!=', $doctor->id)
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
