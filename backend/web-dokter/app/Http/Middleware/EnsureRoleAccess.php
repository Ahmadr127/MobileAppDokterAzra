<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleAccess
{
    /**
     * Memastikan pengguna memiliki peran yang sesuai untuk mengakses rute.
     */
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        $allowed = match ($scope) {
            'doctor' => $user->isDoctor(),
            'dashboard' => $user->isDashboardStaff(),
            'manajer' => $user->isManajer(),
            'direktur' => $user->isDirektur(),
            default => false,
        };

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman atau tindakan ini.');
        }

        return $next($request);
    }
}
