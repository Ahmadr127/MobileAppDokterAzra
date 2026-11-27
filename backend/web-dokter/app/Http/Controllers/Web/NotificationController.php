<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Doctor;
use App\Models\Notification;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        $query = Notification::where('doctor_id', $doctor->id)
            ->orderByDesc('created_at');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $notifications = $query->get();

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead($id)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        Notification::where('id', $id)
            ->where('doctor_id', $doctor->id)
            ->update(['is_read' => true]);

        return back()->with('success', 'Notifikasi ditandai dibaca.');
    }

    public function markAllAsRead()
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        Notification::where('doctor_id', $doctor->id)
            ->update(['is_read' => true]);

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
