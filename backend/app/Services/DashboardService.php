<?php

namespace App\Services;

use App\Enums\StatusPengajuan;
use App\Enums\StatusPeriode;
use App\Enums\StatusVerifikasi;
use App\Models\LogAktivitas;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Dapatkan data ringkasan dashboard sesuai peran pengguna aktif.
     */
    public function getDashboardData(User $user): array
    {
        $roleCode = $user->role ? $user->role->KODE_ROLE : null;

        $notifikasiBelumDibaca = Notifikasi::where('USER_ID', $user->USER_ID)
            ->where('IS_READ', false)
            ->count();

        return match ($roleCode) {
            'PGWI' => $this->getDashboardPegawai($user, $notifikasiBelumDibaca),
            'VRFK' => $this->getDashboardVerifikator($user, $notifikasiBelumDibaca),
            'ADMN' => $this->getDashboardAdmin($user, $notifikasiBelumDibaca),
            default => [
                'role' => $roleCode,
                'notifikasi_belum_dibaca' => $notifikasiBelumDibaca,
            ],
        };
    }

    /**
     * Dashboard untuk Pegawai (PGWI).
     */
    private function getDashboardPegawai(User $user, int $notifikasiBelumDibaca): array
    {
        $pegawai = $user->pegawai;
        if (! $pegawai) {
            return [
                'role' => 'PGWI',
                'pegawai' => null,
                'pesan' => 'Data pegawai belum ditautkan ke akun ini.',
                'notifikasi_belum_dibaca' => $notifikasiBelumDibaca,
            ];
        }

        $pegawai->load(['unitKerja', 'jabatan', 'pangkatGolongan']);

        // Hitung informasi TMT
        $tmtTerakhir = $pegawai->TMT_KGB_TERAKHIR ? Carbon::parse($pegawai->TMT_KGB_TERAKHIR) : null;
        $tmtDiajukan = $tmtTerakhir ? $tmtTerakhir->copy()->addYears(2) : null;
        $tglPengingat = $tmtDiajukan ? $tmtDiajukan->copy()->subMonths(3) : null;

        // Cek periode dibuka
        $periodeDibuka = PeriodePengajuan::where('STATUS_PERIODE', StatusPeriode::DIBUKA->value)->first();

        // Ambil pengajuan terkini
        $pengajuanAktif = Pengajuan::with(['periodePengajuan.jenisLayanan', 'detailKgb', 'persyaratanPengajuan.detailBerkas'])
            ->where('ID_PEGAWAI', $pegawai->ID_PEGAWAI)
            ->orderBy('ID_PENGAJUAN', 'desc')
            ->first();

        $itemPerluPerbaikan = 0;
        $itemPerluPerbaikanList = [];

        if ($pengajuanAktif) {
            foreach ($pengajuanAktif->persyaratanPengajuan as $item) {
                // cari berkas versi terkini
                $berkasTerkini = $item->detailBerkas->sortByDesc('NOMER_VERSI')->first();
                if ($berkasTerkini && $berkasTerkini->STATUS_VERIFIKASI === StatusVerifikasi::REVISI->value) {
                    $itemPerluPerbaikan++;
                    $itemPerluPerbaikanList[] = [
                        'id_item' => $item->ID_ITEM,
                        'nama_persyaratan' => $item->NAMA_PERSYARATAN,
                        'catatan' => $berkasTerkini->CATATAN_VERIFIKASI,
                    ];
                }
            }
        }

        // Siap diajukan jika: TMT lengkap, periode aktif ada, dan belum ada pengajuan yang sedang diproses
        $adaPengajuanSedangProses = $pengajuanAktif && in_array($pengajuanAktif->STATUS_PENGAJUAN, [
            StatusPengajuan::DIAJUKAN->value,
            StatusPengajuan::SEDANG_DIVERIFIKASI->value,
            StatusPengajuan::PERLU_PERBAIKAN->value,
        ]);

        $siapDiajukan = !empty($tmtTerakhir) && !empty($periodeDibuka) && !$adaPengajuanSedangProses;

        return [
            'role' => 'PGWI',
            'pegawai' => [
                'id_pegawai' => $pegawai->ID_PEGAWAI,
                'nama' => $pegawai->NAMA_PEGAWAI,
                'nip' => $pegawai->NIP,
                'unit_kerja' => $pegawai->unitKerja?->NAMA_UNIT,
                'jabatan' => $pegawai->jabatan?->NAMA_JABATAN,
                'pangkat_golongan' => $pegawai->pangkatGolongan ? "{$pegawai->pangkatGolongan->NAMA_PANGKAT} ({$pegawai->pangkatGolongan->GOLONGAN})" : null,
            ],
            'tmt_info' => [
                'tmt_kgb_terakhir' => $tmtTerakhir?->toDateString(),
                'tmt_kgb_diajukan' => $tmtDiajukan?->toDateString(),
                'tanggal_pengingat' => $tglPengingat?->toDateString(),
                'status_dasar' => $tmtTerakhir ? 'Lengkap' : 'Belum Lengkap (Hubungi Admin)',
                'siap_diajukan' => $siapDiajukan,
            ],
            'pengajuan_aktif' => $pengajuanAktif ? [
                'id_pengajuan' => $pengajuanAktif->ID_PENGAJUAN,
                'status_pengajuan' => $pengajuanAktif->STATUS_PENGAJUAN,
                'tanggal_pengajuan' => $pengajuanAktif->TANGGAL_PENGAJUAN?->toDateString(),
                'periode' => [
                    'id_periode' => $pengajuanAktif->periodePengajuan->ID_PERIODE,
                    'nama_periode' => $pengajuanAktif->periodePengajuan->NAMA_PERIODE,
                    'status_periode' => $pengajuanAktif->periodePengajuan->STATUS_PERIODE,
                ],
                'target_tmt' => $pengajuanAktif->detailKgb?->TMT_KGB_DIAJUKAN?->toDateString(),
                'gaji_pokok_lama' => $pengajuanAktif->detailKgb?->GAJI_POKOK_LAMA,
                'item_perlu_perbaikan_count' => $itemPerluPerbaikan,
                'item_perlu_perbaikan_list' => $itemPerluPerbaikanList,
            ] : null,
            'notifikasi_belum_dibaca' => $notifikasiBelumDibaca,
        ];
    }

    /**
     * Dashboard untuk Verifikator (VRFK).
     */
    private function getDashboardVerifikator(User $user, int $notifikasiBelumDibaca): array
    {
        $idPegawaiVerifikator = $user->ID_PEGAWAI;

        // Hitung antrean (kecualikan pengajuan milik verifikator sendiri sesuai aturan bisnis U12)
        $queryAntrean = Pengajuan::query();
        if ($idPegawaiVerifikator) {
            $queryAntrean->where('ID_PEGAWAI', '!=', $idPegawaiVerifikator);
        }

        $diajukanCount = (clone $queryAntrean)->where('STATUS_PENGAJUAN', StatusPengajuan::DIAJUKAN->value)->count();
        $sedangDiverifikasiCount = (clone $queryAntrean)->where('STATUS_PENGAJUAN', StatusPengajuan::SEDANG_DIVERIFIKASI->value)->count();
        $perluPerbaikanCount = (clone $queryAntrean)->where('STATUS_PENGAJUAN', StatusPengajuan::PERLU_PERBAIKAN->value)->count();

        // Hitung hasil keputusan
        $disetujuiCount = Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::DISETUJUI_VERIFIKATOR->value)->count();
        $ditolakCount = Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::DITOLAK->value)->count();

        // Ambil 5 antrean paling membutuhkan tindakan
        $antreanTerbaru = Pengajuan::with(['pegawai.unitKerja', 'periodePengajuan', 'detailKgb'])
            ->when($idPegawaiVerifikator, fn($q) => $q->where('ID_PEGAWAI', '!=', $idPegawaiVerifikator))
            ->whereIn('STATUS_PENGAJUAN', [
                StatusPengajuan::DIAJUKAN->value,
                StatusPengajuan::SEDANG_DIVERIFIKASI->value,
                StatusPengajuan::PERLU_PERBAIKAN->value,
            ])
            ->orderBy('ID_PENGAJUAN', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($p) {
                return [
                    'id_pengajuan' => $p->ID_PENGAJUAN,
                    'status_pengajuan' => $p->STATUS_PENGAJUAN,
                    'nip' => $p->pegawai?->NIP,
                    'nama_pegawai' => $p->pegawai?->NAMA_PEGAWAI,
                    'unit_kerja' => $p->pegawai?->unitKerja?->NAMA_UNIT,
                    'target_tmt' => $p->detailKgb?->TMT_KGB_DIAJUKAN?->toDateString(),
                    'tanggal_pengajuan' => $p->TANGGAL_PENGAJUAN?->toDateString(),
                ];
            });

        $periodeAktif = PeriodePengajuan::where('STATUS_PERIODE', StatusPeriode::DIBUKA->value)->get();

        return [
            'role' => 'VRFK',
            'antrean' => [
                'diajukan' => $diajukanCount,
                'sedang_diverifikasi' => $sedangDiverifikasiCount,
                'perlu_perbaikan' => $perluPerbaikanCount,
                'total_antrean' => $diajukanCount + $sedangDiverifikasiCount + $perluPerbaikanCount,
            ],
            'hasil' => [
                'disetujui' => $disetujuiCount,
                'ditolak' => $ditolakCount,
            ],
            'antrean_terbaru' => $antreanTerbaru,
            'periode_aktif_count' => $periodeAktif->count(),
            'notifikasi_belum_dibaca' => $notifikasiBelumDibaca,
        ];
    }

    /**
     * Dashboard untuk Admin (ADMN).
     */
    private function getDashboardAdmin(User $user, int $notifikasiBelumDibaca): array
    {
        $totalPegawai = Pegawai::count();
        $totalUsers = User::count();

        // Pegawai dengan TMT kosong
        $pegawaiTmtKosongCount = Pegawai::whereNull('TMT_KGB_TERAKHIR')->count();
        $pegawaiTmtKosongSample = Pegawai::with('unitKerja')
            ->whereNull('TMT_KGB_TERAKHIR')
            ->limit(5)
            ->get()
            ->map(fn($p) => [
                'id_pegawai' => $p->ID_PEGAWAI,
                'nip' => $p->NIP,
                'nama' => $p->NAMA_PEGAWAI,
                'unit_kerja' => $p->unitKerja?->NAMA_UNIT,
            ]);

        // Rekap pegawai per unit
        $pegawaiPerUnit = DB::table('PEGAWAI')
            ->join('UNIT_KERJA', 'PEGAWAI.ID_UNIT', '=', 'UNIT_KERJA.ID_UNIT')
            ->select('UNIT_KERJA.NAMA_UNIT', DB::raw('count(PEGAWAI.ID_PEGAWAI) as total'))
            ->groupBy('UNIT_KERJA.ID_UNIT', 'UNIT_KERJA.NAMA_UNIT')
            ->get();

        // Rekap administratif pengajuan (hanya agregasi status, tanpa buka akses dokumen pribadi)
        $rekapPengajuan = [
            'draft' => Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::DRAFT->value)->count(),
            'diajukan' => Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::DIAJUKAN->value)->count(),
            'sedang_diverifikasi' => Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::SEDANG_DIVERIFIKASI->value)->count(),
            'perlu_perbaikan' => Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::PERLU_PERBAIKAN->value)->count(),
            'disetujui' => Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::DISETUJUI_VERIFIKATOR->value)->count(),
            'ditolak' => Pengajuan::where('STATUS_PENGAJUAN', StatusPengajuan::DITOLAK->value)->count(),
            'total' => Pengajuan::count(),
        ];

        // Periode aktif
        $periodeAktif = PeriodePengajuan::where('STATUS_PERIODE', StatusPeriode::DIBUKA->value)->get();

        // 5 Aktivitas log terbaru
        $logTerbaru = LogAktivitas::with('user.pegawai')
            ->orderBy('ID_LOG', 'desc')
            ->limit(5)
            ->get()
            ->map(fn($l) => [
                'id_log' => $l->ID_LOG,
                'aktivitas' => $l->AKTIVITAS,
                'pelaksana' => $l->user?->pegawai?->NAMA_PEGAWAI ?? $l->user?->USERNAME ?? 'SISTEM',
                'waktu' => $l->WAKTU?->toIso8601String(),
            ]);

        return [
            'role' => 'ADMN',
            'rekap_pegawai' => [
                'total_pegawai' => $totalPegawai,
                'total_users' => $totalUsers,
                'per_unit' => $pegawaiPerUnit,
            ],
            'data_tmt_belum_lengkap' => [
                'total' => $pegawaiTmtKosongCount,
                'daftar' => $pegawaiTmtKosongSample,
            ],
            'rekap_pengajuan' => $rekapPengajuan,
            'periode_aktif_count' => $periodeAktif->count(),
            'aktivitas_terbaru' => $logTerbaru,
            'notifikasi_belum_dibaca' => $notifikasiBelumDibaca,
        ];
    }
}
