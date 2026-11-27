<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\HospitalAnnouncement;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $doctor = $user->doctor ?? Doctor::first();

        $today = Carbon::today();
        $visits = PatientVisit::with('patient')
            ->where('doctor_id', $doctor->id)
            ->whereDate('visit_date', $today)
            ->orderBy('scheduled_at')
            ->get();

        $totalInap = $visits->filter(fn($v) => str_contains($v->patient->care_type, 'Rawat Inap'))->count();
        $belumVisit = $visits->where('visit_status', 'belum_visit')->count();
        $poli = $visits->filter(fn($v) => str_contains($v->patient->care_type, 'Poli'))->count();

        $upcomingVisit = $visits->firstWhere('visit_status', 'belum_visit') ?? $visits->first();
        $announcements = HospitalAnnouncement::orderByDesc('published_at')->take(5)->get();

        return view('doctor.home', compact(
            'doctor',
            'visits',
            'totalInap',
            'belumVisit',
            'poli',
            'upcomingVisit',
            'announcements'
        ));
    }
}
