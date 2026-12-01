<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureDashboardAbility
{
    /**
     * Memastikan pengguna memiliki hak akses modul tertentu berdasarkan peran RBAC.
     */
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = Auth::user();

        if (!$user || $user->isDoctor()) {
            abort(403, 'Akses ditolak.');
        }

        $allowed = match ($ability) {
            'leaves' => $user->canAccessLeaves(),
            'leaves_l1' => $user->isApproverL1(),
            'leaves_l2' => $user->isApproverL2(),
            'announcements' => $user->canAccessAnnouncements(),
            'patients' => $user->canAccessPatientSchedule(),
            'jasmed' => $user->canAccessJasmed(),
            'audit' => $user->canAccessAudit(),
            default => false,
        };

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman atau tindakan ini.');
        }

        return $next($request);
    }
}
