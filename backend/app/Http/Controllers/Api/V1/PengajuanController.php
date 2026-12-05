<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pegawai\StorePengajuanRequest;
use App\Http\Requests\Pegawai\UpdateDetailKgbRequest;
use App\Http\Resources\DetailKgbResource;
use App\Http\Resources\PengajuanResource;
use App\Models\Pengajuan;
use App\Services\PengajuanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengajuanController extends Controller
{
    public function __construct(
        private readonly PengajuanService $pengajuanService,
    ) {}

    /**
     * Daftar pengajuan (paginated).
     * Pegawai: hanya milik sendiri.
     * Admin/Verifikator: semua, optional filter id_pegawai.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $kodeRole = $user->role->KODE_ROLE ?? null;
        $isPrivileged = in_array($kodeRole, ['ADMN', 'VRFK'], true);

        $query = Pengajuan::query();

        if ($isPrivileged) {
            if ($request->filled('id_pegawai')) {
                $query->where('ID_PEGAWAI', $request->input('id_pegawai'));
            }
        } else {
            $pegawai = $user->pegawai;

            if (! $pegawai) {
                return response()->json([
                    'message' => 'Data pegawai tidak ditemukan untuk akun ini.',
                ], 404);
            }

            $query->where('ID_PEGAWAI', $pegawai->ID_PEGAWAI);
        }

        if ($request->filled('status_pengajuan')) {
            $query->where('STATUS_PENGAJUAN', $request->input('status_pengajuan'));
        }

        if ($request->filled('id_periode')) {
            $query->where('ID_PERIODE', $request->input('id_periode'));
        }

        $query->with([
            'detailKgb',
            'pegawai.unitKerja',
            'periodePengajuan.jenisLayanan',
            'persyaratanPengajuan.berkasTerkini',
        ]);

        $query->orderByDesc('ID_PENGAJUAN');

        $perPage = min((int) $request->input('per_page', 15), 100);
        $paginated = $query->paginate($perPage);

        return PengajuanResource::collection($paginated)
            ->additional(['message' => 'Daftar pengajuan berhasil diambil.'])
            ->response();
    }

    /**
     * Buat draf pengajuan baru.
     */
    public function store(StorePengajuanRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $pengajuan = $this->pengajuanService->buatDraf(
            $user,
            $request->validated('id_periode'),
        );

        $pengajuan->load([
            'detailKgb',
            'periodePengajuan.jenisLayanan',
            'persyaratanPengajuan.berkasTerkini',
        ]);

        return (new PengajuanResource($pengajuan))
            ->additional(['message' => 'Draf pengajuan berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail pengajuan.
     * Pemilik, Admin, atau Verifikator.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $pengajuan = Pengajuan::findOrFail($id);

        $this->authorizeAccess($request, $pengajuan);

        $pengajuan->load([
            'detailKgb',
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'pegawai.pangkatGolongan',
            'periodePengajuan.jenisLayanan',
            'persyaratanPengajuan.berkasTerkini',
            'persyaratanPengajuan.detailBerkas',
        ]);

        return response()->json([
            'data'    => new PengajuanResource($pengajuan),
            'message' => 'Detail pengajuan berhasil diambil.',
        ]);
    }

    /**
     * Update detail KGB pada pengajuan milik pegawai.
     */
    public function updateDetailKgb(UpdateDetailKgbRequest $request, int $id): JsonResponse
    {
        $pengajuan = Pengajuan::findOrFail($id);

        $this->authorizeOwner($request, $pengajuan);

        $detailKgb = $this->pengajuanService->updateDetailKgb(
            $pengajuan,
            $request->validated('gaji_pokok_lama'),
        );

        return response()->json([
            'data'    => new DetailKgbResource($detailKgb),
            'message' => 'Detail KGB berhasil diperbarui.',
        ]);
    }

    /**
     * Ajukan pengajuan (draft → diajukan).
     */
    public function submit(Request $request, int $id): JsonResponse
    {
        $pengajuan = Pengajuan::findOrFail($id);

        $this->authorizeOwner($request, $pengajuan);

        $pengajuan = $this->pengajuanService->submit($request->user(), $pengajuan);

        $pengajuan->load([
            'detailKgb',
            'periodePengajuan.jenisLayanan',
            'persyaratanPengajuan.berkasTerkini',
        ]);

        return response()->json([
            'data'    => new PengajuanResource($pengajuan),
            'message' => 'Pengajuan berhasil diajukan.',
        ]);
    }

    /**
     * Ajukan ulang setelah perbaikan (perlu_perbaikan → diajukan).
     */
    public function resubmit(Request $request, int $id): JsonResponse
    {
        $pengajuan = Pengajuan::findOrFail($id);

        $this->authorizeOwner($request, $pengajuan);

        $pengajuan = $this->pengajuanService->resubmit($request->user(), $pengajuan);

        $pengajuan->load([
            'detailKgb',
            'periodePengajuan.jenisLayanan',
            'persyaratanPengajuan.berkasTerkini',
        ]);

        return response()->json([
            'data'    => new PengajuanResource($pengajuan),
            'message' => 'Pengajuan berhasil diajukan ulang.',
        ]);
    }

    /**
     * Timeline riwayat pengajuan.
     */
    public function timeline(Request $request, int $id): JsonResponse
    {
        $pengajuan = Pengajuan::findOrFail($id);

        $this->authorizeAccess($request, $pengajuan);

        $timeline = $this->pengajuanService->getTimeline($pengajuan);

        return response()->json([
            'data'    => $timeline,
            'message' => 'Timeline pengajuan berhasil diambil.',
        ]);
    }

    /**
     * Pastikan user adalah pemilik pengajuan.
     */
    private function authorizeOwner(Request $request, Pengajuan $pengajuan): void
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $pegawai = $user->pegawai;

        if (! $pegawai || (int) $pegawai->ID_PEGAWAI !== (int) $pengajuan->ID_PEGAWAI) {
            abort(403, 'Anda tidak memiliki akses terhadap pengajuan ini.');
        }
    }

    /**
     * Pastikan user adalah pemilik, Admin, atau Verifikator.
     */
    private function authorizeAccess(Request $request, Pengajuan $pengajuan): void
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $user->loadMissing('role');
        $kodeRole = $user->role->KODE_ROLE ?? null;

        if (in_array($kodeRole, ['ADMN', 'VRFK'], true)) {
            return;
        }

        $pegawai = $user->pegawai;

        if (! $pegawai || (int) $pegawai->ID_PEGAWAI !== (int) $pengajuan->ID_PEGAWAI) {
            abort(403, 'Anda tidak memiliki akses terhadap pengajuan ini.');
        }
    }
}
