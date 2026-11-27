<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Doctor;
use App\Models\JasmedItem;
use Carbon\Carbon;

class JasmedController extends Controller
{
    public function index(Request $request)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        $periodKey = $request->input('period', Carbon::now()->format('Y-m'));

        $query = JasmedItem::where('doctor_id', $doctor->id)
            ->where('period_key', $periodKey)
            ->orderByDesc('service_date');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->get();

        $allItems = JasmedItem::where('doctor_id', $doctor->id)
            ->where('period_key', $periodKey)
            ->get();

        $totalKlaim = $allItems->sum('amount');
        $totalPending = $allItems->where('status', 'pending')->sum('amount');
        $totalCair = $allItems->where('status', 'cair')->sum('amount');

        $settings = $doctor->settings;
        $hideAmount = session('hide_jasmed', $settings->hide_jasmed_amount ?? false);

        return view('jasmed.index', compact(
            'items',
            'totalKlaim',
            'totalPending',
            'totalCair',
            'periodKey',
            'hideAmount'
        ));
    }

    public function toggleMask(Request $request)
    {
        $current = session('hide_jasmed', false);
        session(['hide_jasmed' => !$current]);
        return back();
    }
}
