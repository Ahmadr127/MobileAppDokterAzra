<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $user->requireDoctor();

        $query = Notification::where('user_id', $user->id)
            ->orderByDesc('created_at');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $notifications = $query->get();

        return view('dokter.notifikasi.index', compact('notifications'));
    }

    public function markAsRead($id)
    {
        $user = Auth::user();
        $user->requireDoctor();

        Notification::where('id', $id)
            ->where('user_id', $user->id)
            ->update(['is_read' => true]);

        return back()->with('success', 'Notifikasi ditandai dibaca.');
    }

    public function markAllAsRead()
    {
        $user = Auth::user();
        $user->requireDoctor();

        Notification::where('user_id', $user->id)
            ->update(['is_read' => true]);

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
