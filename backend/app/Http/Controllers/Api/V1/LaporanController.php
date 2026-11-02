<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(private readonly LaporanService $laporanService) {}

    /**
     * Daftar pengajuan KGB yang disetujui verifikator.
     * GET /laporan/kgb-disetujui
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $this->ensureVerifikator($user);

        $filters = [
            'id_periode'   => $request->input('id_periode'),
            'id_unit'      => $request->input('id_unit'),
            'tgl_mulai'    => $request->input('tgl_mulai'),
            'tgl_selesai'  => $request->input('tgl_selesai'),
            'tmt_diajukan' => $request->input('tmt_diajukan'),
        ];

        $data = $this->laporanService->getLaporanKgbDisetujui($filters);

        return response()->json([
            'data'    => $data->map(fn ($p) => [
                'id_pengajuan'      => $p->ID_PENGAJUAN,
                'nip'               => $p->pegawai->NIP ?? null,
                'nama_pegawai'      => $p->pegawai->NAMA_PEGAWAI ?? null,
                'unit_kerja'        => $p->pegawai->unitKerja->NAMA_UNIT ?? null,
                'jabatan'           => $p->pegawai->jabatan->NAMA_JABATAN ?? null,
                'pangkat_golongan'  => trim(
                    ($p->pegawai->pangkatGolongan->NAMA_PANGKAT ?? '') .
                    ' ' .
                    ($p->pegawai->pangkatGolongan->GOLONGAN_RUANG ?? '')
                ),
                'periode'           => $p->periodePengajuan->NAMA_PERIODE ?? null,
                'tanggal_pengajuan' => $p->TANGGAL_PENGAJUAN?->format('Y-m-d'),
                'tmt_kgb_terakhir'  => $p->detailKgb?->TMT_KGB_TERAKHIR?->format('Y-m-d'),
                'tmt_kgb_diajukan'  => $p->detailKgb?->TMT_KGB_DIAJUKAN?->format('Y-m-d'),
                'gaji_pokok_lama'   => (int) ($p->detailKgb?->GAJI_POKOK_LAMA ?? 0),
                'status_pengajuan'  => $p->STATUS_PENGAJUAN,
                'waktu_persetujuan' => $p->approvalLog->first()?->WAKTU?->format('Y-m-d H:i:s'),
                'nama_verifikator'  => $p->approvalLog->first()?->user?->pegawai?->NAMA_PEGAWAI
                    ?? $p->approvalLog->first()?->user?->USERNAME
                    ?? null,
            ])->values(),
            'total'   => $data->count(),
            'message' => 'Laporan KGB disetujui berhasil diambil.',
        ]);
    }

    /**
     * Export laporan KGB disetujui ke Excel.
     * GET /laporan/kgb-disetujui/export
     */
    public function export(Request $request): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $this->ensureVerifikator($user);

        $filters = [
            'id_periode'   => $request->input('id_periode'),
            'id_unit'      => $request->input('id_unit'),
            'tgl_mulai'    => $request->input('tgl_mulai'),
            'tgl_selesai'  => $request->input('tgl_selesai'),
            'tmt_diajukan' => $request->input('tmt_diajukan'),
        ];

        return $this->laporanService->exportExcel($user, $filters);
    }

    /**
     * Pastikan user memiliki role VRFK atau ADMN.
     * Admin perlu akses laporan untuk keperluan rekap dan monitoring.
     */
    private function ensureVerifikator(\App\Models\User $user): void
    {
        $kodeRole = $user->role?->KODE_ROLE;

        if (! in_array($kodeRole, ['VRFK', 'ADMN'], true)) {
            abort(403, 'Hanya verifikator atau admin yang dapat mengakses endpoint ini.');
        }
    }
}
