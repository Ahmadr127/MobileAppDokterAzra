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
        $doctor = Auth::user()->requireDoctor();

        $query = JasmedItem::where('doctor_id', $doctor->id)
            ->orderByDesc('service_date');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->get();

        $allItems = JasmedItem::where('doctor_id', $doctor->id)->get();

        $totalKlaim = $allItems->sum('amount');
        $totalPending = $allItems->where('status', 'pending')->sum('amount');
        $totalCair = $allItems->where('status', 'cair')->sum('amount');
        $filterCounts = [
            'all' => $allItems->count(),
            'pending' => $allItems->where('status', 'pending')->count(),
            'terverifikasi' => $allItems->where('status', 'terverifikasi')->count(),
            'cair' => $allItems->where('status', 'cair')->count(),
        ];

        $hideAmount = session('hide_jasmed', false);

        return view('dokter.jasmed.index', compact(
            'items',
            'totalKlaim',
            'totalPending',
            'totalCair',
            'filterCounts',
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
