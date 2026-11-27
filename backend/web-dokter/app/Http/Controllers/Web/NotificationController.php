<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Doctor;
use App\Models\Notification;

class NotificationController extends Controller
{
    public function index()
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        $notifications = Notification::where('doctor_id', $doctor->id)
            ->orderByDesc('created_at')
            ->get();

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
