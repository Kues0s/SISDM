<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LogAktivitasResource;
use App\Models\LogAktivitas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    /**
     * Tampilkan log aktivitas terpagina dengan filter untuk Admin.
     */
    public function index(Request $request): JsonResponse
    {
        $query = LogAktivitas::with(['user.role', 'user.pegawai']);

        if ($request->filled('tanggal')) {
            $query->whereDate('WAKTU', $request->input('tanggal'));
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('WAKTU', '>=', $request->input('tanggal_mulai'));
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('WAKTU', '<=', $request->input('tanggal_selesai'));
        }

        if ($request->filled('user_id')) {
            $query->where('USER_ID', $request->input('user_id'));
        }

        if ($request->filled('entity_type')) {
            $query->where('ENTITY_TYPE', $request->input('entity_type'));
        }

        if ($request->filled('entity_id')) {
            $query->where('ENTITY_ID', $request->input('entity_id'));
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $paginated = $query->orderByDesc('ID_LOG')->paginate($perPage);

        return response()->json([
            'data'    => LogAktivitasResource::collection($paginated->items()),
            'meta'    => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
            'message' => 'Log aktivitas berhasil diambil.',
        ], 200);
    }
}
