<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Resources\PegawaiResource;
use App\Http\Resources\UserResource;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Masuk ke sistem (SPA cookie Sanctum).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $request->ensureIsNotRateLimited();

        if (! Auth::attempt(['USERNAME' => $request->username, 'password' => $request->password])) {
            $request->hitRateLimiter();

            return response()->json([
                'message' => 'Nama pengguna atau kata sandi tidak cocok.',
            ], 401);
        }

        $request->clearRateLimiter();
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load(['role', 'pegawai.unitKerja', 'pegawai.jabatan', 'pegawai.pangkatGolongan']);

        AuditLogService::log($user->USER_ID, 'Pengguna berhasil masuk ke sistem', 'USERS', $user->USER_ID);

        return response()->json([
            'data'    => new UserResource($user),
            'message' => 'Login berhasil.',
        ], 200);
    }

    /**
     * Keluar dari sistem dan batalkan sesi.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            AuditLogService::log($user->USER_ID, 'Pengguna keluar dari sistem', 'USERS', $user->USER_ID);
        }

        Auth::guard('web')->logout();
        Auth::forgetGuards();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ], 200);
    }

    /**
     * Dapatkan data akun pengguna aktif.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Sesi tidak ditemukan atau telah kedaluwarsa.',
            ], 401);
        }

        $user->load(['role', 'pegawai.unitKerja', 'pegawai.jabatan', 'pegawai.pangkatGolongan']);

        return response()->json([
            'data'    => new UserResource($user),
            'message' => 'Data pengguna berhasil diambil.',
        ], 200);
    }

    /**
     * Ubah kata sandi pengguna pemilik sesi.
     */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! Hash::check($request->current_password, $user->PASSWORD)) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak cocok.',
                'errors'  => [
                    'current_password' => ['Kata sandi saat ini tidak cocok.'],
                ],
            ], 422);
        }

        $user->PASSWORD = Hash::make($request->password);
        $user->save();

        AuditLogService::log($user->USER_ID, 'Pengguna mengubah kata sandi akun', 'USERS', $user->USER_ID);

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
        ], 200);
    }

    /**
     * Dapatkan profil pegawai terkait akun aktif beserta TMT_KGB_TERAKHIR.
     */
    public function mePegawai(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->pegawai) {
            return response()->json([
                'message' => 'Data pegawai tidak ditemukan untuk akun ini.',
            ], 404);
        }

        $pegawai = $user->pegawai->load(['unitKerja', 'jabatan', 'pangkatGolongan']);

        return response()->json([
            'data'    => new PegawaiResource($pegawai),
            'message' => 'Data profil pegawai berhasil diambil.',
        ], 200);
    }
}
