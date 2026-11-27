<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HospitalAnnouncement;
use Carbon\Carbon;

class AnnouncementManagementController extends Controller
{
    public function index()
    {
        $announcements = HospitalAnnouncement::orderByDesc('published_at')->get();
        return view('dashboard.announcements.index', compact('announcements'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'summary' => 'required|string',
            'category' => 'required|string',
        ]);

        HospitalAnnouncement::create([
            'title' => $request->title,
            'summary' => $request->summary,
            'category' => $request->category,
            'published_at' => Carbon::now(),
        ]);

        return back()->with('success', 'Pengumuman resmi rumah sakit berhasil dipublikasikan ke seluruh dokter.');
    }
}
