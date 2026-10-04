<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verifikator\KeputusanRequest;
use App\Http\Requests\Verifikator\VerifikasiBerkasRequest;
use App\Http\Resources\DetailBerkasResource;
use App\Http\Resources\PengajuanResource;
use App\Models\DetailBerkas;
use App\Models\Pengajuan;
use App\Services\VerifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerifikasiController extends Controller
{
    public function __construct(private readonly VerifikasiService $verifikasiService) {}

    /**
     * Antrean pengajuan yang perlu diverifikasi.
     * GET /verifikasi/pengajuan
     */
    public function antrean(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $this->ensureVerifikator($user);

        $filters = [
            'id_periode' => $request->input('id_periode'),
            'id_unit'    => $request->input('id_unit'),
            'search'     => $request->input('search'),
            'per_page'   => min((int) $request->input('per_page', 15), 100),
        ];

        $paginated = $this->verifikasiService->getAntrean($user, $filters);

        return PengajuanResource::collection($paginated)
            ->additional(['message' => 'Antrean verifikasi berhasil diambil.'])
            ->response();
    }

    /**
     * Mulai proses verifikasi pengajuan.
     * POST /verifikasi/pengajuan/{id}/mulai
     */
    public function mulai(Request $request, int $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $this->ensureVerifikator($user);

        $pengajuan = Pengajuan::findOrFail($id);

        $pengajuan = $this->verifikasiService->mulaiVerifikasi($user, $pengajuan);

        $pengajuan->load([
            'detailKgb',
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'pegawai.pangkatGolongan',
            'periodePengajuan.jenisLayanan',
            'persyaratanPengajuan.berkasTerkini',
        ]);

        return response()->json([
            'data'    => new PengajuanResource($pengajuan),
            'message' => 'Verifikasi pengajuan dimulai.',
        ]);
    }

    /**
     * Verifikasi berkas individual.
     * PATCH /verifikasi/berkas/{id}
     */
    public function verifikasiBerkas(VerifikasiBerkasRequest $request, int $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $this->ensureVerifikator($user);

        $berkas = DetailBerkas::findOrFail($id);

        $berkas = $this->verifikasiService->verifikasiBerkas(
            $user,
            $berkas,
            $request->validated('status_verifikasi'),
            $request->validated('catatan'),
        );

        return response()->json([
            'data'    => new DetailBerkasResource($berkas),
            'message' => 'Berkas berhasil diverifikasi.',
        ]);
    }

    /**
     * Buat keputusan verifikasi (disetujui/ditolak/perlu_perbaikan).
     * POST /verifikasi/pengajuan/{id}/keputusan
     */
    public function keputusan(KeputusanRequest $request, int $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $this->ensureVerifikator($user);

        $pengajuan = Pengajuan::findOrFail($id);

        $pengajuan = $this->verifikasiService->buatKeputusan(
            $user,
            $pengajuan,
            $request->validated('keputusan'),
            $request->validated('catatan'),
        );

        $pengajuan->load([
            'detailKgb',
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'pegawai.pangkatGolongan',
            'periodePengajuan.jenisLayanan',
            'persyaratanPengajuan.berkasTerkini',
        ]);

        return response()->json([
            'data'    => new PengajuanResource($pengajuan),
            'message' => 'Keputusan verifikasi berhasil disimpan.',
        ]);
    }

    /**
     * Pastikan user memiliki role VRFK.
     */
    private function ensureVerifikator(\App\Models\User $user): void
    {
        if ($user->role?->KODE_ROLE !== 'VRFK') {
            abort(403, 'Hanya verifikator yang dapat mengakses endpoint ini.');
        }
    }
}
