<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRiwayatJabatanRequest;
use App\Http\Requests\Admin\StoreRiwayatPangkatRequest;
use App\Http\Requests\Admin\UpdateRiwayatJabatanRequest;
use App\Http\Requests\Admin\UpdateRiwayatPangkatRequest;
use App\Http\Resources\RiwayatJabatanResource;
use App\Http\Resources\RiwayatPangkatResource;
use App\Models\Pegawai;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPangkat;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RiwayatController extends Controller
{
    // ==========================================
    // RIWAYAT JABATAN
    // ==========================================

    public function indexJabatan(int $id): JsonResponse
    {
        $pegawai = Pegawai::findOrFail($id);

        $riwayats = RiwayatJabatan::with('jabatan')
            ->where('ID_PEGAWAI', $pegawai->ID_PEGAWAI)
            ->orderByDesc('TMT_JABATAN')
            ->get();

        return response()->json([
            'data'    => RiwayatJabatanResource::collection($riwayats),
            'message' => 'Daftar riwayat jabatan berhasil diambil.',
        ], 200);
    }

    public function storeJabatan(StoreRiwayatJabatanRequest $request, int $id): JsonResponse
    {
        $pegawai = Pegawai::findOrFail($id);

        $riwayat = RiwayatJabatan::create([
            'ID_PEGAWAI'  => $pegawai->ID_PEGAWAI,
            'ID_JABATAN'  => $request->input('id_jabatan'),
            'TMT_JABATAN' => $request->input('tmt_jabatan'),
            'NOMER_SK'    => trim($request->input('nomer_sk')),
            'TANGGAL_SK'  => $request->input('tanggal_sk'),
            'FILE_SK'     => null,
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan riwayat jabatan untuk pegawai {$pegawai->NIP} (SK: {$riwayat->NOMER_SK})",
            'RIWAYAT_JABATAN',
            $riwayat->ID_RIWAYAT
        );

        $riwayat->load('jabatan');

        return response()->json([
            'data'    => new RiwayatJabatanResource($riwayat),
            'message' => 'Riwayat jabatan berhasil ditambahkan.',
        ], 201);
    }

    public function updateJabatan(UpdateRiwayatJabatanRequest $request, int $id): JsonResponse
    {
        $riwayat = RiwayatJabatan::findOrFail($id);

        if ($request->has('id_jabatan')) {
            $riwayat->ID_JABATAN = $request->input('id_jabatan');
        }
        if ($request->has('tmt_jabatan')) {
            $riwayat->TMT_JABATAN = $request->input('tmt_jabatan');
        }
        if ($request->has('nomer_sk')) {
            $riwayat->NOMER_SK = trim($request->input('nomer_sk'));
        }
        if ($request->has('tanggal_sk')) {
            $riwayat->TANGGAL_SK = $request->input('tanggal_sk');
        }

        $riwayat->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui riwayat jabatan ID {$riwayat->ID_RIWAYAT}",
            'RIWAYAT_JABATAN',
            $riwayat->ID_RIWAYAT
        );

        $riwayat->load('jabatan');

        return response()->json([
            'data'    => new RiwayatJabatanResource($riwayat),
            'message' => 'Riwayat jabatan berhasil diperbarui.',
        ], 200);
    }

    // ==========================================
    // RIWAYAT PANGKAT
    // ==========================================

    public function indexPangkat(int $id): JsonResponse
    {
        $pegawai = Pegawai::findOrFail($id);

        $riwayats = RiwayatPangkat::with('pangkatGolongan')
            ->where('ID_PEGAWAI', $pegawai->ID_PEGAWAI)
            ->orderByDesc('TMT_PANGKAT')
            ->get();

        return response()->json([
            'data'    => RiwayatPangkatResource::collection($riwayats),
            'message' => 'Daftar riwayat pangkat berhasil diambil.',
        ], 200);
    }

    public function storePangkat(StoreRiwayatPangkatRequest $request, int $id): JsonResponse
    {
        $pegawai = Pegawai::findOrFail($id);

        $riwayat = RiwayatPangkat::create([
            'ID_PEGAWAI'  => $pegawai->ID_PEGAWAI,
            'ID_PANGKAT'  => $request->input('id_pangkat'),
            'TMT_PANGKAT' => $request->input('tmt_pangkat'),
            'NOMER_SK'    => trim($request->input('nomer_sk')),
            'TANGGAL_SK'  => $request->input('tanggal_sk'),
            'FILE_SK'     => null,
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan riwayat pangkat untuk pegawai {$pegawai->NIP} (SK: {$riwayat->NOMER_SK})",
            'RIWAYAT_PANGKAT',
            $riwayat->ID_RIWAYAT_PANGKAT
        );

        $riwayat->load('pangkatGolongan');

        return response()->json([
            'data'    => new RiwayatPangkatResource($riwayat),
            'message' => 'Riwayat pangkat berhasil ditambahkan.',
        ], 201);
    }

    public function updatePangkat(UpdateRiwayatPangkatRequest $request, int $id): JsonResponse
    {
        $riwayat = RiwayatPangkat::findOrFail($id);

        if ($request->has('id_pangkat')) {
            $riwayat->ID_PANGKAT = $request->input('id_pangkat');
        }
        if ($request->has('tmt_pangkat')) {
            $riwayat->TMT_PANGKAT = $request->input('tmt_pangkat');
        }
        if ($request->has('nomer_sk')) {
            $riwayat->NOMER_SK = trim($request->input('nomer_sk'));
        }
        if ($request->has('tanggal_sk')) {
            $riwayat->TANGGAL_SK = $request->input('tanggal_sk');
        }

        $riwayat->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui riwayat pangkat ID {$riwayat->ID_RIWAYAT_PANGKAT}",
            'RIWAYAT_PANGKAT',
            $riwayat->ID_RIWAYAT_PANGKAT
        );

        $riwayat->load('pangkatGolongan');

        return response()->json([
            'data'    => new RiwayatPangkatResource($riwayat),
            'message' => 'Riwayat pangkat berhasil diperbarui.',
        ], 200);
    }
}
