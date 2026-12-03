<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\JasmedItemResource;
use App\Models\JasmedItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JasmedController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()->requireDoctor();
        $period = $request->input('period', Carbon::now()->format('Y-m'));

        $items = JasmedItem::where('doctor_id', $doctor->id)
            ->where('period_key', $period)
            ->orderByDesc('service_date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => JasmedItemResource::collection($items),
        ]);
    }
}
