<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Melacak waktu aktivitas terakhir pengguna di session.
 *
 * Endpoint yang tercantum di $passiveRoutes (misal polling notifikasi)
 * TIDAK memperbarui last_activity, sehingga tidak me-reset timer idle.
 * Jika selisih waktu sejak last_activity melebihi SESSION_LIFETIME,
 * user di-logout dan session di-invalidasi.
 */
class TrackIdleTimeout
{
    /**
     * URI (tanpa prefix) yang dianggap pasif — tidak me-reset idle timer.
     * Gunakan path relatif terhadap prefix API, misal 'v1/notifikasi'.
     */
    protected array $passiveRoutes = [
        'v1/notifikasi',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $lifetime = (int) config('session.lifetime', 30); // menit
        $now = time();
        $lastActivity = $request->session()->get('last_activity');

        // Cek apakah sesi sudah idle melebihi batas
        if ($lastActivity && ($now - $lastActivity) > ($lifetime * 60)) {
            Auth::guard('web')->logout();
            Auth::forgetGuards();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.',
            ], 401);
        }

        // Perbarui last_activity hanya untuk request non-pasif
        if (! $this->isPassiveRoute($request)) {
            $request->session()->put('last_activity', $now);
        }

        return $next($request);
    }

    /**
     * Periksa apakah request saat ini termasuk route pasif.
     */
    protected function isPassiveRoute(Request $request): bool
    {
        $path = $request->path(); // misal 'api/v1/notifikasi'

        foreach ($this->passiveRoutes as $passive) {
            // Cocokkan akhiran path (prefix 'api/' mungkin ada atau tidak)
            if (str_ends_with($path, $passive) || str_contains($path, $passive . '?')) {
                return true;
            }
        }

        return false;
    }
}
