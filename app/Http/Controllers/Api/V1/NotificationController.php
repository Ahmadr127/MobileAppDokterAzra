<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->user()->requireDoctor();

        $query = Notification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $items = $query->get()->map(fn (Notification $n) => [
            'id' => $n->id,
            'user_id' => $n->user_id,
            'category' => $n->category,
            'title' => $n->title,
            'body' => $n->body,
            'is_read' => $n->is_read,
            'created_at' => $n->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $request->user()->requireDoctor();

        Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai dibaca.',
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->requireDoctor();

        Notification::where('user_id', $request->user()->id)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai dibaca.',
        ]);
    }
}
