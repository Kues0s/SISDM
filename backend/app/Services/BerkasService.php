<?php

namespace App\Services;

use App\Enums\StatusPengajuan;
use App\Enums\StatusPeriode;
use App\Enums\StatusVerifikasi;
use App\Models\DetailBerkas;
use App\Models\PersyaratanPengajuan;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BerkasService
{
    /**
     * Upload berkas untuk item persyaratan pengajuan.
     */
    public function upload(PersyaratanPengajuan $item, UploadedFile $file): DetailBerkas
    {
        $pengajuan = $item->pengajuan;

        $this->validateEditableStatus($pengajuan);
        $this->validatePeriodeDibuka($pengajuan);

        $filePath = null;

        return DB::transaction(function () use ($item, $file, &$filePath) {
            // Lock item row
            $item = PersyaratanPengajuan::lockForUpdate()->findOrFail($item->ID_ITEM);
            $pengajuan = $item->pengajuan;

            // Tentukan nomer versi
            $maxVersi = DetailBerkas::where('ID_ITEM', $item->ID_ITEM)->max('NOMER_VERSI');
            $nomerVersi = ($maxVersi ?? 0) + 1;

            // Generate nama file server-side
            $timestamp = Carbon::now('Asia/Makassar')->format('Ymd_His');
            $extension = $file->getClientOriginalExtension();
            $filePath = "berkas/{$pengajuan->ID_PENGAJUAN}/{$item->ID_ITEM}/{$nomerVersi}_{$timestamp}.{$extension}";

            // Simpan file ke disk
            $stored = Storage::disk('berkas')->put($filePath, file_get_contents($file->getRealPath()));
            if (!$stored) {
                throw new HttpException(500, 'Gagal menyimpan file ke storage.');
            }

            try {
                $detailBerkas = new DetailBerkas();
                $detailBerkas->ID_ITEM = $item->ID_ITEM;
                $detailBerkas->FILE_PATH = $filePath;
                $detailBerkas->STATUS_VERIFIKASI = StatusVerifikasi::MENUNGGU_VERIFIKASI->value;
                $detailBerkas->NOMER_VERSI = $nomerVersi;
                $detailBerkas->DIUNGGAH_PADA = Carbon::now('Asia/Makassar');
                $detailBerkas->save();

                return $detailBerkas;
            } catch (\Throwable $e) {
                // Hapus file dari storage jika DB insert gagal
                Storage::disk('berkas')->delete($filePath);
                throw $e;
            }
        });
    }

    /**
     * Download / preview berkas.
     */
    public function download(DetailBerkas $berkas, string $disposition = 'inline'): StreamedResponse
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('berkas');

        if (!$disk->exists($berkas->FILE_PATH)) {
            throw new HttpException(404, 'File tidak ditemukan di storage.');
        }

        return $disk->response($berkas->FILE_PATH, null, [], $disposition);
    }

    /**
     * Validasi status pengajuan bisa diedit (draft/perlu_perbaikan).
     */
    private function validateEditableStatus($pengajuan): void
    {
        $editableStatuses = [
            StatusPengajuan::DRAFT->value,
            StatusPengajuan::PERLU_PERBAIKAN->value,
        ];

        if (!in_array($pengajuan->STATUS_PENGAJUAN, $editableStatuses, true)) {
            throw new HttpException(422, 'Berkas hanya bisa diunggah saat pengajuan berstatus draft atau perlu perbaikan.');
        }
    }

    /**
     * Validasi periode pengajuan sedang dibuka.
     */
    private function validatePeriodeDibuka($pengajuan): void
    {
        $periode = $pengajuan->periodePengajuan;

        if (!$periode || $periode->STATUS_PERIODE !== StatusPeriode::DIBUKA->value) {
            throw new HttpException(422, 'Periode pengajuan tidak sedang dibuka.');
        }
    }
}
