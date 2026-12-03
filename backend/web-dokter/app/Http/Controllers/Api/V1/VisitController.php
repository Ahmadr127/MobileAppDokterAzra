<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PatientVisitResource;
use App\Models\Notification;
use App\Models\PatientVisit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();

        $visits = PatientVisit::with('patient')
            ->where('doctor_id', $doctor->id)
            ->orderBy('scheduled_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => PatientVisitResource::collection($visits),
        ]);
    }

    public function complete(Request $request, int $visit): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();

        DB::transaction(function () use ($visit, $doctor) {
            $record = PatientVisit::with('patient')
                ->where('id', $visit)
                ->where('doctor_id', $doctor->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->visit_status === 'belum_visit') {
                $record->update([
                    'visit_status' => 'sudah_visit',
                    'visited_at' => Carbon::now(),
                ]);

                if ($doctor->user_id) {
                    $patientName = $record->patient?->full_name ?? 'Pasien';
                    Notification::create([
                        'user_id' => $doctor->user_id,
                        'category' => 'visit',
                        'title' => 'Visite Pasien Selesai',
                        'body' => "Visite pasien {$patientName} telah diselesaikan pada " . Carbon::now()->format('H:i') . ' WIB.',
                        'is_read' => false,
                    ]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Visit selesai.',
        ]);
    }
}
