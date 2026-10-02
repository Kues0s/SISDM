<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreJenisLayananRequest;
use App\Http\Requests\Admin\UpdateJenisLayananRequest;
use App\Http\Resources\JenisLayananResource;
use App\Models\JenisLayanan;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JenisLayananController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = JenisLayanan::query();

        if ($request->filled('status_layanan')) {
            $query->where('STATUS_LAYANAN', $request->input('status_layanan'));
        }

        $layanans = $query->orderBy('ID_LAYANAN')->get();

        return response()->json([
            'data'    => JenisLayananResource::collection($layanans),
            'message' => 'Daftar jenis layanan berhasil diambil.',
        ], 200);
    }

    public function store(StoreJenisLayananRequest $request): JsonResponse
    {
        $layanan = JenisLayanan::create([
            'KODE_LAYANAN'   => trim($request->input('kode_layanan')),
            'NAMA_LAYANAN'   => trim($request->input('nama_layanan')),
            'KATEGORI'       => $request->filled('kategori') ? trim($request->input('kategori')) : null,
            'STATUS_LAYANAN' => $request->input('status_layanan'),
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan jenis layanan baru: {$layanan->NAMA_LAYANAN} ({$layanan->KODE_LAYANAN})",
            'JENIS_LAYANAN',
            $layanan->ID_LAYANAN
        );

        return response()->json([
            'data'    => new JenisLayananResource($layanan),
            'message' => 'Jenis layanan berhasil ditambahkan.',
        ], 201);
    }

    public function update(UpdateJenisLayananRequest $request, int $id): JsonResponse
    {
        $layanan = JenisLayanan::findOrFail($id);

        if ($request->has('kode_layanan')) {
            $layanan->KODE_LAYANAN = trim($request->input('kode_layanan'));
        }

        if ($request->has('nama_layanan')) {
            $layanan->NAMA_LAYANAN = trim($request->input('nama_layanan'));
        }

        if ($request->has('status_layanan')) {
            $layanan->STATUS_LAYANAN = $request->input('status_layanan');
        }

        if ($request->has('kategori')) {
            $layanan->KATEGORI = $request->filled('kategori') ? trim($request->input('kategori')) : null;
        }

        $layanan->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui jenis layanan: {$layanan->NAMA_LAYANAN} ({$layanan->KODE_LAYANAN})",
            'JENIS_LAYANAN',
            $layanan->ID_LAYANAN
        );

        return response()->json([
            'data'    => new JenisLayananResource($layanan),
            'message' => 'Jenis layanan berhasil diperbarui.',
        ], 200);
    }
}
