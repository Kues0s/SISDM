<?php

namespace App\Services;

use App\Enums\StatusPengajuan;
use App\Models\LogAktivitas;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PengingatKgbService
{
    /**
     * Jalankan proses pengingat KGB berkala.
     * Mengembalikan ringkasan proses: [diproses, dikirim, dilewati, tmt_kosong].
     */
    public function prosesPengingat(?Carbon $tanggalReferensi = null): array
    {
        $hariIni = $tanggalReferensi ? $tanggalReferensi->copy()->startOfDay() : Carbon::today();

        $stats = [
            'diproses'   => 0,
            'dikirim'    => 0,
            'dilewati'   => 0,
            'tmt_kosong' => 0,
            'detail'     => [],
        ];

        // Ambil semua pegawai dengan relasi user
        $daftarPegawai = Pegawai::with('user')->get();

        foreach ($daftarPegawai as $pegawai) {
            $stats['diproses']++;

            // Jika TMT KGB terakhir kosong, jangan buat perkiraan palsu
            if (empty($pegawai->TMT_KGB_TERAKHIR)) {
                $stats['tmt_kosong']++;
                continue;
            }

            // Jika pegawai belum punya akun user, notifikasi tidak bisa dikirim ke sesi
            if (! $pegawai->user) {
                $stats['dilewati']++;
                continue;
            }

            $tmtTerakhir = Carbon::parse($pegawai->TMT_KGB_TERAKHIR);
            // Target TMT = TMT Terakhir + 2 tahun kalender
            $targetTmt = $tmtTerakhir->copy()->addYears(2);
            // Tanggal Pengingat = Target TMT - 3 bulan kalender
            $tanggalPengingat = $targetTmt->copy()->subMonths(3);

            $targetTmtStr = $targetTmt->toDateString();
            $tanggalPengingatStr = $tanggalPengingat->toDateString();

            // Cek apakah tanggal hari ini sudah mencapai atau melewati tanggal pengingat
            if ($hariIni->lt($tanggalPengingat)) {
                $stats['dilewati']++;
                continue;
            }

            // Cek apakah target TMT tersebut telah memiliki pengajuan aktif / disetujui:
            // diajukan, sedang_diverifikasi, perlu_perbaikan, disetujui_verifikator
            $adaPengajuanAktif = DB::table('PENGAJUAN')
                ->join('DETAIL_KGB', 'PENGAJUAN.ID_PENGAJUAN', '=', 'DETAIL_KGB.ID_PENGAJUAN')
                ->where('PENGAJUAN.ID_PEGAWAI', $pegawai->ID_PEGAWAI)
                ->where('DETAIL_KGB.TMT_KGB_DIAJUKAN', $targetTmtStr)
                ->whereIn('PENGAJUAN.STATUS_PENGAJUAN', [
                    StatusPengajuan::DIAJUKAN->value,
                    StatusPengajuan::SEDANG_DIVERIFIKASI->value,
                    StatusPengajuan::PERLU_PERBAIKAN->value,
                    StatusPengajuan::DISETUJUI_VERIFIKATOR->value,
                ])
                ->exists();

            if ($adaPengajuanAktif) {
                $stats['dilewati']++;
                continue;
            }

            // Deduplikasi menggunakan transaksi & lock
            $dikirim = DB::transaction(function () use ($pegawai, $targetTmtStr, $tanggalPengingatStr) {
                // Kunci baris PEGAWAI untuk mencegah race condition
                Pegawai::where('ID_PEGAWAI', $pegawai->ID_PEGAWAI)->lockForUpdate()->first();

                // Cek apakah sudah pernah ada log reminder untuk target TMT ini
                $sudahTercatat = LogAktivitas::where('ENTITY_TYPE', 'PEGAWAI')
                    ->where('ENTITY_ID', $pegawai->ID_PEGAWAI)
                    ->where('AKTIVITAS', 'like', "reminder_kgb: target={$targetTmtStr}%")
                    ->exists();

                if ($sudahTercatat) {
                    return false;
                }

                $waktuSekarang = now();

                // Buat notifikasi untuk user pegawai
                Notifikasi::create([
                    'USER_ID'    => $pegawai->user->USER_ID,
                    'JUDUL'      => 'Pengingat Kenaikan Gaji Berkala (KGB)',
                    'PESAN'      => "Waktu pengajuan KGB target TMT {$targetTmtStr} mendekat (jadwal pengingat {$tanggalPengingatStr}). Silakan persiapkan berkas pengajuan Anda.",
                    'IS_READ'    => false,
                    'CREATED_AT' => $waktuSekarang,
                ]);

                // Catat log aktivitas event terstruktur ringkas
                LogAktivitas::create([
                    'USER_ID'     => null, // event sistem / scheduler
                    'AKTIVITAS'   => "reminder_kgb: target={$targetTmtStr} pegawai={$pegawai->ID_PEGAWAI}",
                    'ENTITY_TYPE' => 'PEGAWAI',
                    'ENTITY_ID'   => $pegawai->ID_PEGAWAI,
                    'WAKTU'       => $waktuSekarang,
                ]);

                return true;
            });

            if ($dikirim) {
                $stats['dikirim']++;
                $stats['detail'][] = [
                    'nip'              => $pegawai->NIP,
                    'target_tmt'       => $targetTmtStr,
                    'tanggal_pengingat'=> $tanggalPengingatStr,
                ];
            } else {
                $stats['dilewati']++;
            }
        }

        return $stats;
    }
}
