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
        $user = $request->user() ?? Auth::user();
        $isApi = $request->is('api/*') || $request->expectsJson();

        if (!$user) {
            if ($isApi) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        $allowed = match ($scope) {
            'doctor' => $user->isDoctor(),
            'admin' => $user->isAdmin(),
            'dashboard' => $user->isDashboardStaff(),
            'manajer' => $user->isManajer(),
            'direktur' => $user->isDirektur(),
            default => false,
        };

        if (!$allowed) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
                ], 403);
            }

            abort(403, 'Anda tidak memiliki hak akses untuk halaman atau tindakan ini.');
        }

        return $next($request);
    }
}
