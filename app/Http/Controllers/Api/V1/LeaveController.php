<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeaveRequest;
use App\Http\Resources\DoctorResource;
use App\Http\Resources\LeaveRequestResource;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Services\LeaveWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveWorkflowService $leaveWorkflow
    ) {}

    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();

        $leaves = LeaveRequest::with(['poliReplacementDoctor', 'igdVisiteReplacementDoctor'])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => LeaveRequestResource::collection($leaves),
            'meta' => [
                'annual_leave_quota' => $doctor->annual_leave_quota,
            ],
        ]);
    }

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();

        $leave = $this->leaveWorkflow->submit(
            $doctor,
            $request->validated(),
            $request->file('attachment')
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti berhasil dikirim ke Manajer (Tingkat 1).',
            'data' => new LeaveRequestResource($leave),
        ], 201);
    }

    public function replacements(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();

        $doctors = Doctor::where('is_active', true)
            ->where('id', '!=', $doctor->id)
            ->orderBy('full_name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => DoctorResource::collection($doctors),
        ]);
    }
}
