<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function index()
    {
        $logs = AuditLog::with('actor')->orderByDesc('created_at')->get();
        return view('dasbor.catatan-audit.index', compact('logs'));
    }
}
