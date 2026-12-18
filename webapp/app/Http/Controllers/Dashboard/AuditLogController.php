<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);
        $action = trim((string) $request->query('action', ''));
        $targetType = trim((string) $request->query('target_type', ''));

        $query = AuditLog::query()
            ->with('actor')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($targetType !== '') {
            $query->where('target_type', $targetType);
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('action', 'like', "%{$escaped}%")
                    ->orWhere('target_type', 'like', "%{$escaped}%")
                    ->orWhere('ip_address', 'like', "%{$escaped}%")
                    ->orWhereHas('actor', function ($actorQuery) use ($escaped) {
                        $actorQuery->where('name', 'like', "%{$escaped}%")
                            ->orWhere('username', 'like', "%{$escaped}%");
                    });
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $totalCount = AuditLog::count();
        $todayCount = AuditLog::whereDate('created_at', today())->count();
        $uniqueActorsCount = AuditLog::distinct('actor_user_id')->count('actor_user_id');

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $targetTypes = AuditLog::query()
            ->select('target_type')
            ->distinct()
            ->orderBy('target_type')
            ->pluck('target_type');

        return view('dasbor.audit-log.index', compact(
            'logs',
            'search',
            'action',
            'targetType',
            'totalCount',
            'todayCount',
            'uniqueActorsCount',
            'actions',
            'targetTypes'
        ));
    }
}
