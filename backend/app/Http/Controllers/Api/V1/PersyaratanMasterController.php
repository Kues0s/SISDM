<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePersyaratanMasterRequest;
use App\Http\Requests\Admin\UpdatePersyaratanMasterRequest;
use App\Http\Resources\PersyaratanMasterResource;
use App\Models\PersyaratanMaster;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PersyaratanMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PersyaratanMaster::with('jenisLayanan');

        if ($request->filled('id_layanan')) {
            $query->where('ID_LAYANAN', $request->input('id_layanan'));
        }

        $persyaratans = $query->orderBy('ID_LAYANAN')->orderBy('URUTAN')->get();

        return response()->json([
            'data'    => PersyaratanMasterResource::collection($persyaratans),
            'message' => 'Daftar persyaratan master berhasil diambil.',
        ], 200);
    }

    public function store(StorePersyaratanMasterRequest $request): JsonResponse
    {
        $persyaratan = PersyaratanMaster::create([
            'ID_LAYANAN'       => $request->input('id_layanan'),
            'NAMA_PERSYARATAN' => trim($request->input('nama_persyaratan')),
            'WAJIB'            => $request->boolean('wajib') ? 1 : 0,
            'URUTAN'           => (int) $request->input('urutan'),
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan persyaratan master baru: {$persyaratan->NAMA_PERSYARATAN}",
            'PERSYARATAN_MASTER',
            $persyaratan->ID_PERSYARATAN
        );

        $persyaratan->load('jenisLayanan');

        return response()->json([
            'data'    => new PersyaratanMasterResource($persyaratan),
            'message' => 'Persyaratan master berhasil ditambahkan.',
        ], 201);
    }

    public function update(UpdatePersyaratanMasterRequest $request, int $id): JsonResponse
    {
        $persyaratan = PersyaratanMaster::findOrFail($id);

        if ($request->has('id_layanan')) {
            $persyaratan->ID_LAYANAN = $request->input('id_layanan');
        }

        if ($request->has('nama_persyaratan')) {
            $persyaratan->NAMA_PERSYARATAN = trim($request->input('nama_persyaratan'));
        }

        if ($request->has('wajib')) {
            $persyaratan->WAJIB = $request->boolean('wajib') ? 1 : 0;
        }

        if ($request->has('urutan')) {
            $persyaratan->URUTAN = (int) $request->input('urutan');
        }

        $persyaratan->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui persyaratan master: {$persyaratan->NAMA_PERSYARATAN}",
            'PERSYARATAN_MASTER',
            $persyaratan->ID_PERSYARATAN
        );

        $persyaratan->load('jenisLayanan');

        return response()->json([
            'data'    => new PersyaratanMasterResource($persyaratan),
            'message' => 'Persyaratan master berhasil diperbarui.',
        ], 200);
    }
}
