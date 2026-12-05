<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotifikasiResource;
use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    /**
     * Daftar notifikasi milik user (paginated).
     * GET /notifikasi
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $paginated = Notifikasi::where('USER_ID', $user->USER_ID)
            ->orderByDesc('CREATED_AT')
            ->paginate(15);

        return NotifikasiResource::collection($paginated)
            ->additional(['message' => 'Daftar notifikasi berhasil diambil.'])
            ->response();
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca.
     * PATCH /notifikasi/{id}/dibaca
     */
    public function tandaiDibaca(Request $request, int $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $notifikasi = Notifikasi::where('ID_NOTIFIKASI', $id)->firstOrFail();

        if ((int) $notifikasi->USER_ID !== (int) $user->USER_ID) {
            abort(403, 'Anda tidak memiliki akses terhadap notifikasi ini.');
        }

        $notifikasi->IS_READ = true;
        $notifikasi->save();

        return response()->json([
            'data'    => new NotifikasiResource($notifikasi),
            'message' => 'Notifikasi berhasil ditandai sebagai dibaca.',
        ]);
    }

    /**
     * Tandai semua notifikasi milik user sebagai sudah dibaca.
     * PATCH /notifikasi/baca-semua
     */
    public function tandaiSemuaDibaca(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $updatedCount = Notifikasi::where('USER_ID', $user->USER_ID)
            ->where('IS_READ', false)
            ->update(['IS_READ' => true]);

        return response()->json([
            'message' => 'Semua notifikasi berhasil ditandai sebagai dibaca.',
            'updated_count' => $updatedCount,
        ]);
    }
}
