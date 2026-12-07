<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Memastikan pengguna memiliki permission yang dibutuhkan untuk mengakses rute.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user() ?? Auth::user();
        $isApi = $request->is('api/*') || $request->expectsJson();

        if (!$user) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->route('login');
        }

        $required = explode('|', $permission);
        $allowed = false;
        foreach ($required as $perm) {
            if ($user->hasPermission(trim($perm))) {
                $allowed = true;
                break;
            }
        }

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
