<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles Daftar KODE_ROLE yang diperbolehkan (misal: ADMN, PGWI, VRFK)
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Sesi tidak ditemukan atau telah kedaluwarsa.',
            ], 401);
        }

        $user->loadMissing('role');
        $userRole = $user->role?->KODE_ROLE;

        if (! in_array($userRole, $roles, true)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses untuk melakukan tindakan ini.',
            ], 403);
        }

        return $next($request);
    }
}
