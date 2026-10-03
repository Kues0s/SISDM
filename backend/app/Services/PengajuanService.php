<?php

namespace App\Services;

use App\Enums\StatusLayanan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPeriode;
use App\Models\ApprovalLog;
use App\Models\DetailKgb;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\PersyaratanMaster;
use App\Models\PersyaratanPengajuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PengajuanService
{
    /**
     * Buat draf pengajuan KGB baru.
     */
    public function buatDraf(User $user, int $idPeriode): Pengajuan
    {
        $pegawai = $user->pegawai;
        if (!$pegawai) {
            throw new HttpException(422, 'User tidak memiliki data pegawai.');
        }

        $periode = PeriodePengajuan::findOrFail($idPeriode);

        if ($periode->STATUS_PERIODE !== StatusPeriode::DIBUKA->value) {
            throw new HttpException(422, 'Periode pengajuan tidak sedang dibuka.');
        }

        $layanan = $periode->jenisLayanan;
        if (!$layanan || $layanan->STATUS_LAYANAN !== StatusLayanan::AKTIF->value) {
            throw new HttpException(422, 'Layanan tidak aktif.');
        }

        if (is_null($pegawai->TMT_KGB_TERAKHIR)) {
            throw new HttpException(422, 'TMT KGB terakhir belum diisi pada data pegawai.');
        }

        $tmtKgbTerakhir = Carbon::parse($pegawai->TMT_KGB_TERAKHIR);
        $tmtKgbDiajukan = $tmtKgbTerakhir->copy()->addYears(2);

        $pengajuan = new Pengajuan();
        $pengajuan->ID_PEGAWAI = $pegawai->ID_PEGAWAI;
        $pengajuan->ID_PERIODE = $idPeriode;
        $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::DRAFT->value;
        $pengajuan->save();

        $detailKgb = new DetailKgb();
        $detailKgb->ID_PENGAJUAN = $pengajuan->ID_PENGAJUAN;
        $detailKgb->TMT_KGB_TERAKHIR = $tmtKgbTerakhir->toDateString();
        $detailKgb->TMT_KGB_DIAJUKAN = $tmtKgbDiajukan->toDateString();
        $detailKgb->GAJI_POKOK_LAMA = null;
        $detailKgb->save();

        $masterItems = PersyaratanMaster::where('ID_LAYANAN', $periode->ID_LAYANAN)
            ->orderBy('URUTAN')
            ->get();

        foreach ($masterItems as $master) {
            $item = new PersyaratanPengajuan();
            $item->ID_PENGAJUAN = $pengajuan->ID_PENGAJUAN;
            $item->ID_PERSYARATAN = $master->ID_PERSYARATAN;
            $item->NAMA_PERSYARATAN = $master->NAMA_PERSYARATAN;
            $item->WAJIB = $master->WAJIB;
            $item->URUTAN = $master->URUTAN;
            $item->DIBEKUKAN_PADA = null;
            $item->save();
        }

        $pengajuan->load(['detailKgb', 'persyaratanPengajuan', 'pegawai', 'periodePengajuan']);

        return $pengajuan;
    }

    /**
     * Update detail KGB (gaji pokok lama).
     */
    public function updateDetailKgb(Pengajuan $pengajuan, ?int $gajiPokokLama): DetailKgb
    {
        $this->validateEditableStatus($pengajuan);

        $detailKgb = $pengajuan->detailKgb;
        if (!$detailKgb) {
            throw new HttpException(404, 'Detail KGB tidak ditemukan.');
        }

        $detailKgb->GAJI_POKOK_LAMA = $gajiPokokLama;
        $detailKgb->save();

        return $detailKgb;
    }

    /**
     * Submit pengajuan dari status draft ke diajukan.
     */
    public function submit(User $user, Pengajuan $pengajuan): Pengajuan
    {
        // Fase 1: Sinkronisasi draf dengan master (transaksi terpisah)
        // Harus persist meskipun submit gagal, agar pegawai tahu ada persyaratan baru.
        DB::transaction(function () use ($pengajuan) {
            $periode = PeriodePengajuan::lockForUpdate()->findOrFail($pengajuan->ID_PERIODE);
            $this->sinkronisasiDenganMaster($pengajuan, $periode->ID_LAYANAN);
        });

        // Fase 2: Submit atomik (validasi, pembekuan, status change)
        return DB::transaction(function () use ($user, $pengajuan) {
            // Lock rows in consistent order: pegawai → periode → pengajuan
            $pegawai = Pegawai::lockForUpdate()->findOrFail($pengajuan->ID_PEGAWAI);
            $periode = PeriodePengajuan::lockForUpdate()->findOrFail($pengajuan->ID_PERIODE);
            $pengajuan = Pengajuan::lockForUpdate()->findOrFail($pengajuan->ID_PENGAJUAN);

            if ($pengajuan->STATUS_PENGAJUAN !== StatusPengajuan::DRAFT->value) {
                throw new HttpException(422, 'Pengajuan hanya bisa disubmit dari status draft.');
            }

            if ($periode->STATUS_PERIODE !== StatusPeriode::DIBUKA->value) {
                throw new HttpException(422, 'Periode pengajuan tidak sedang dibuka.');
            }

            // Reload persyaratan setelah sinkronisasi
            $pengajuan->load('persyaratanPengajuan.detailBerkas');

            // Validasi semua item wajib punya berkas
            $this->validateBerkasWajib($pengajuan);

            // Cek duplikat TMT
            $this->validateDuplikatTmt($pengajuan);

            $now = Carbon::now('Asia/Makassar');

            // Bekukan semua item persyaratan
            PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuan->ID_PENGAJUAN)
                ->update(['DIBEKUKAN_PADA' => $now]);

            $pengajuan->TANGGAL_PENGAJUAN = $now->toDateString();
            $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::DIAJUKAN->value;
            $pengajuan->save();

            AuditLogService::log(
                $user->USER_ID,
                "Mengajukan pengajuan KGB #{$pengajuan->ID_PENGAJUAN}",
                'Pengajuan',
                $pengajuan->ID_PENGAJUAN
            );

            $pengajuan->load(['detailKgb', 'persyaratanPengajuan.detailBerkas', 'pegawai', 'periodePengajuan']);

            return $pengajuan;
        });
    }

    /**
     * Resubmit pengajuan dari status perlu_perbaikan ke diajukan.
     */
    public function resubmit(User $user, Pengajuan $pengajuan): Pengajuan
    {
        return DB::transaction(function () use ($user, $pengajuan) {
            // Lock rows in consistent order: pegawai → periode → pengajuan
            $pegawai = Pegawai::lockForUpdate()->findOrFail($pengajuan->ID_PEGAWAI);
            $periode = PeriodePengajuan::lockForUpdate()->findOrFail($pengajuan->ID_PERIODE);
            $pengajuan = Pengajuan::lockForUpdate()->findOrFail($pengajuan->ID_PENGAJUAN);

            if ($pengajuan->STATUS_PENGAJUAN !== StatusPengajuan::PERLU_PERBAIKAN->value) {
                throw new HttpException(422, 'Pengajuan hanya bisa diresubmit dari status perlu perbaikan.');
            }

            if ($periode->STATUS_PERIODE !== StatusPeriode::DIBUKA->value) {
                throw new HttpException(422, 'Periode pengajuan tidak sedang dibuka.');
            }

            // Reload persyaratan
            $pengajuan->load('persyaratanPengajuan.detailBerkas');

            // Validasi semua item wajib punya berkas
            $this->validateBerkasWajib($pengajuan);

            // Cek duplikat TMT
            $this->validateDuplikatTmt($pengajuan);

            // TIDAK menimpa DIBEKUKAN_PADA & TANGGAL_PENGAJUAN
            $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::DIAJUKAN->value;
            $pengajuan->save();

            AuditLogService::log(
                $user->USER_ID,
                "Mengajukan ulang pengajuan KGB #{$pengajuan->ID_PENGAJUAN}",
                'Pengajuan',
                $pengajuan->ID_PENGAJUAN
            );

            $pengajuan->load(['detailKgb', 'persyaratanPengajuan.detailBerkas', 'pegawai', 'periodePengajuan']);

            return $pengajuan;
        });
    }

    /**
     * Ambil timeline pengajuan (gabungan log aktivitas + approval log).
     */
    public function getTimeline(Pengajuan $pengajuan): Collection
    {
        $logAktivitas = LogAktivitas::where('ENTITY_TYPE', 'Pengajuan')
            ->where('ENTITY_ID', $pengajuan->ID_PENGAJUAN)
            ->get()
            ->map(function (LogAktivitas $log) {
                return [
                    'tipe' => 'log_aktivitas',
                    'waktu' => $log->WAKTU,
                    'aktivitas' => $log->AKTIVITAS,
                    'user_id' => $log->USER_ID,
                ];
            });

        $approvalLogs = ApprovalLog::where('ID_PENGAJUAN', $pengajuan->ID_PENGAJUAN)
            ->get()
            ->map(function (ApprovalLog $approval) {
                return [
                    'tipe' => 'approval_log',
                    'waktu' => $approval->WAKTU,
                    'keputusan' => $approval->KEPUTUSAN,
                    'catatan' => $approval->CATATAN,
                    'user_id' => $approval->USER_ID,
                ];
            });

        return $logAktivitas->concat($approvalLogs)
            ->sortBy('waktu')
            ->values();
    }

    /**
     * Validasi bahwa pengajuan dalam status yang boleh diedit (draft/perlu_perbaikan).
     */
    private function validateEditableStatus(Pengajuan $pengajuan): void
    {
        $editableStatuses = [
            StatusPengajuan::DRAFT->value,
            StatusPengajuan::PERLU_PERBAIKAN->value,
        ];

        if (!in_array($pengajuan->STATUS_PENGAJUAN, $editableStatuses, true)) {
            throw new HttpException(422, 'Pengajuan tidak dapat diubah pada status saat ini.');
        }
    }

    /**
     * Sinkronisasi persyaratan draf dengan master.
     * Tambah item baru dari master yang belum ada. Hapus item yang tidak ada di master (hanya jika belum punya berkas).
     */
    private function sinkronisasiDenganMaster(Pengajuan $pengajuan, int $idLayanan): void
    {
        $masterItems = PersyaratanMaster::where('ID_LAYANAN', $idLayanan)
            ->orderBy('URUTAN')
            ->get();

        $existingItems = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuan->ID_PENGAJUAN)
            ->get()
            ->keyBy('ID_PERSYARATAN');

        $masterIds = $masterItems->pluck('ID_PERSYARATAN')->toArray();

        // Tambah item baru dari master yang belum ada di pengajuan
        foreach ($masterItems as $master) {
            if (!$existingItems->has($master->ID_PERSYARATAN)) {
                $item = new PersyaratanPengajuan();
                $item->ID_PENGAJUAN = $pengajuan->ID_PENGAJUAN;
                $item->ID_PERSYARATAN = $master->ID_PERSYARATAN;
                $item->NAMA_PERSYARATAN = $master->NAMA_PERSYARATAN;
                $item->WAJIB = $master->WAJIB;
                $item->URUTAN = $master->URUTAN;
                $item->DIBEKUKAN_PADA = null;
                $item->save();
            }
        }

        // Hapus item yang tidak ada di master (hanya jika belum punya berkas)
        foreach ($existingItems as $existing) {
            if (!in_array($existing->ID_PERSYARATAN, $masterIds, true)) {
                $hasBerkas = $existing->detailBerkas()->exists();
                if (!$hasBerkas) {
                    $existing->delete();
                }
            }
        }
    }

    /**
     * Validasi semua item wajib memiliki minimal 1 berkas.
     */
    private function validateBerkasWajib(Pengajuan $pengajuan): void
    {
        $itemWajibTanpaBerkas = $pengajuan->persyaratanPengajuan
            ->filter(function (PersyaratanPengajuan $item) {
                return $item->WAJIB && $item->detailBerkas->isEmpty();
            });

        if ($itemWajibTanpaBerkas->isNotEmpty()) {
            $namaKurang = $itemWajibTanpaBerkas->pluck('NAMA_PERSYARATAN')->implode(', ');
            throw ValidationException::withMessages([
                'persyaratan' => "Berkas wajib belum diunggah untuk: {$namaKurang}.",
            ]);
        }
    }

    /**
     * Validasi tidak ada duplikat pengajuan dengan TMT KGB diajukan yang sama.
     */
    private function validateDuplikatTmt(Pengajuan $pengajuan): void
    {
        $detailKgb = $pengajuan->detailKgb;
        if (!$detailKgb) {
            return;
        }

        $statusAktif = [
            StatusPengajuan::DRAFT->value,
            StatusPengajuan::DIAJUKAN->value,
            StatusPengajuan::SEDANG_DIVERIFIKASI->value,
            StatusPengajuan::PERLU_PERBAIKAN->value,
            StatusPengajuan::DISETUJUI_VERIFIKATOR->value,
        ];

        $duplikat = Pengajuan::where('ID_PEGAWAI', $pengajuan->ID_PEGAWAI)
            ->where('ID_PENGAJUAN', '!=', $pengajuan->ID_PENGAJUAN)
            ->whereIn('STATUS_PENGAJUAN', $statusAktif)
            ->whereHas('detailKgb', function ($query) use ($detailKgb) {
                $query->where('TMT_KGB_DIAJUKAN', $detailKgb->TMT_KGB_DIAJUKAN);
            })
            ->exists();

        if ($duplikat) {
            throw new HttpException(
                409,
                'Sudah ada pengajuan aktif lain dengan TMT KGB diajukan yang sama.'
            );
        }
    }
}
