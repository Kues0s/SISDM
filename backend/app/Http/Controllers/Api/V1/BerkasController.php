<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pegawai\UploadBerkasRequest;
use App\Http\Resources\DetailBerkasResource;
use App\Models\DetailBerkas;
use App\Models\Pengajuan;
use App\Models\PersyaratanPengajuan;
use App\Services\BerkasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    public function __construct(
        private readonly BerkasService $berkasService,
    ) {}

    /**
     * Upload berkas untuk item persyaratan pada pengajuan milik pegawai.
     */
    public function upload(UploadBerkasRequest $request, int $pengajuanId, int $itemId): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $pengajuan = Pengajuan::findOrFail($pengajuanId);

        $this->authorizeOwner($user, $pengajuan);

        $item = PersyaratanPengajuan::where('ID_ITEM', $itemId)
            ->where('ID_PENGAJUAN', $pengajuanId)
            ->firstOrFail();

        $detailBerkas = $this->berkasService->upload(
            $item,
            $request->file('file'),
        );

        return (new DetailBerkasResource($detailBerkas))
            ->additional(['message' => 'Berkas berhasil diunggah.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Download berkas.
     * Pemilik, Admin, atau Verifikator.
     */
    public function download(Request $request, int $id): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $berkas = DetailBerkas::findOrFail($id);
        $berkas->loadMissing('persyaratanPengajuan.pengajuan.pegawai');

        $pengajuan = $berkas->persyaratanPengajuan?->pengajuan;

        if (! $pengajuan) {
            abort(404, 'Pengajuan tidak ditemukan.');
        }

        $user->loadMissing('role');
        $kodeRole = $user->role->KODE_ROLE ?? null;

        if (! in_array($kodeRole, ['ADMN', 'VRFK'], true)) {
            $this->authorizeOwner($user, $pengajuan);
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return $this->berkasService->download($berkas, $disposition);
    }

    /**
     * Pastikan user adalah pemilik pengajuan.
     */
    private function authorizeOwner(\App\Models\User $user, Pengajuan $pengajuan): void
    {
        $pegawai = $user->pegawai;

        if (! $pegawai || (int) $pegawai->ID_PEGAWAI !== (int) $pengajuan->ID_PEGAWAI) {
            abort(403, 'Anda tidak memiliki akses terhadap pengajuan ini.');
        }
    }
}
