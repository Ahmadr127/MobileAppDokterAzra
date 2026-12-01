<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\HospitalAnnouncement;
use App\Models\AuditLog;
use Carbon\Carbon;

class AnnouncementManagementController extends Controller
{
    public function index()
    {
        $announcements = HospitalAnnouncement::orderByDesc('published_at')->get();
        return view('dasbor.pengumuman.index', compact('announcements'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'summary' => 'required|string',
            'category' => 'required|string',
        ]);

        $announcement = HospitalAnnouncement::create([
            'title' => $request->title,
            'summary' => $request->summary,
            'category' => $request->category,
            'published_at' => Carbon::now(),
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'ANNOUNCEMENT_CREATED',
            'target_type' => 'HospitalAnnouncement',
            'target_id' => $announcement->id,
            'new_values' => $announcement->toArray(),
        ]);

        return back()->with('success', 'Pengumuman resmi rumah sakit berhasil dipublikasikan ke seluruh dokter.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'summary' => 'required|string',
            'category' => 'required|string',
        ]);

        $announcement = HospitalAnnouncement::findOrFail($id);
        $oldValues = $announcement->toArray();

        $announcement->update([
            'title' => $request->title,
            'summary' => $request->summary,
            'category' => $request->category,
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'ANNOUNCEMENT_UPDATED',
            'target_type' => 'HospitalAnnouncement',
            'target_id' => $announcement->id,
            'old_values' => $oldValues,
            'new_values' => $announcement->fresh()->toArray(),
        ]);

        return back()->with('success', 'Pengumuman rumah sakit berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $announcement = HospitalAnnouncement::findOrFail($id);
        $oldValues = $announcement->toArray();
        $announcement->delete();

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'ANNOUNCEMENT_DELETED',
            'target_type' => 'HospitalAnnouncement',
            'target_id' => $id,
            'old_values' => $oldValues,
        ]);

        return back()->with('success', 'Pengumuman rumah sakit berhasil dihapus.');
    }
}
