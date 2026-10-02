<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePangkatGolonganRequest;
use App\Http\Requests\Admin\UpdatePangkatGolonganRequest;
use App\Http\Resources\PangkatGolonganResource;
use App\Models\PangkatGolongan;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PangkatGolonganController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $pangkats = PangkatGolongan::orderBy('ID_PANGKAT')->get();

        return response()->json([
            'data'    => PangkatGolonganResource::collection($pangkats),
            'message' => 'Daftar pangkat dan golongan ruang berhasil diambil.',
        ], 200);
    }

    public function store(StorePangkatGolonganRequest $request): JsonResponse
    {
        $pangkat = PangkatGolongan::create([
            'NAMA_PANGKAT'   => trim($request->input('nama_pangkat')),
            'GOLONGAN_RUANG' => trim($request->input('golongan_ruang')),
            'URUTAN_TINGKAT' => (int) $request->input('urutan_tingkat'),
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan pangkat/golongan baru: {$pangkat->NAMA_PANGKAT} ({$pangkat->GOLONGAN_RUANG})",
            'PANGKAT_GOLONGAN',
            $pangkat->ID_PANGKAT
        );

        return response()->json([
            'data'    => new PangkatGolonganResource($pangkat),
            'message' => 'Pangkat/Golongan berhasil ditambahkan.',
        ], 201);
    }

    public function update(UpdatePangkatGolonganRequest $request, int $id): JsonResponse
    {
        $pangkat = PangkatGolongan::findOrFail($id);
        if ($request->has('nama_pangkat')) {
            $pangkat->NAMA_PANGKAT = trim($request->input('nama_pangkat'));
        }
        if ($request->has('golongan_ruang')) {
            $pangkat->GOLONGAN_RUANG = trim($request->input('golongan_ruang'));
        }
        if ($request->has('urutan_tingkat')) {
            $pangkat->URUTAN_TINGKAT = (int) $request->input('urutan_tingkat');
        }
        $pangkat->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui pangkat/golongan: {$pangkat->NAMA_PANGKAT} ({$pangkat->GOLONGAN_RUANG})",
            'PANGKAT_GOLONGAN',
            $pangkat->ID_PANGKAT
        );

        return response()->json([
            'data'    => new PangkatGolonganResource($pangkat),
            'message' => 'Pangkat/Golongan berhasil diperbarui.',
        ], 200);
    }
}
