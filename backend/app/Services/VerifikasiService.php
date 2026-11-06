<?php

namespace App\Services;

use App\Enums\KeputusanApproval;
use App\Enums\StatusPengajuan;
use App\Enums\StatusVerifikasi;
use App\Models\ApprovalLog;
use App\Models\DetailBerkas;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\TahapanApproval;
use App\Models\User;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class VerifikasiService
{
    /**
     * Mulai proses verifikasi pengajuan.
     */
    public function mulaiVerifikasi(User $user, Pengajuan $pengajuan): Pengajuan
    {
        if ($user->pegawai->ID_PEGAWAI === $pengajuan->ID_PEGAWAI) {
            throw new HttpException(403, 'Verifikator tidak boleh memverifikasi pengajuan sendiri.');
        }

        return DB::transaction(function () use ($user, $pengajuan) {
            $pengajuan = Pengajuan::lockForUpdate()->findOrFail($pengajuan->ID_PENGAJUAN);

            if ($pengajuan->STATUS_PENGAJUAN !== StatusPengajuan::DIAJUKAN->value) {
                throw new HttpException(409, 'Status pengajuan telah berubah.');
            }

            $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::SEDANG_DIVERIFIKASI->value;
            $pengajuan->save();

            AuditLogService::log(
                $user->USER_ID,
                "Mulai verifikasi pengajuan #{$pengajuan->ID_PENGAJUAN}",
                'Pengajuan',
                $pengajuan->ID_PENGAJUAN
            );

            $pemilik = Pegawai::find($pengajuan->ID_PEGAWAI)->user;

            if ($pemilik) {
                Notifikasi::create([
                    'USER_ID'    => $pemilik->USER_ID,
                    'JUDUL'      => 'Pengajuan Sedang Diverifikasi',
                    'PESAN'      => 'Pengajuan KGB Anda sedang diperiksa oleh verifikator.',
                    'IS_READ'    => false,
                    'CREATED_AT' => Carbon::now('Asia/Makassar'),
                ]);
            }

            return $pengajuan->fresh();
        });
    }

    /**
     * Verifikasi status berkas individual.
     */
    public function verifikasiBerkas(User $user, DetailBerkas $berkas, string $statusVerifikasi, ?string $catatan): DetailBerkas
    {
        $berkas->load('persyaratanPengajuan.pengajuan');

        $pengajuan = $berkas->persyaratanPengajuan->pengajuan;

        if ($pengajuan->STATUS_PENGAJUAN !== StatusPengajuan::SEDANG_DIVERIFIKASI->value) {
            throw new HttpException(422, 'Pengajuan tidak dalam status sedang diverifikasi.');
        }

        if ($user->pegawai->ID_PEGAWAI === $pengajuan->ID_PEGAWAI) {
            throw new HttpException(403, 'Verifikator tidak boleh memverifikasi pengajuan sendiri.');
        }

        $maxVersi = DetailBerkas::where('ID_ITEM', $berkas->ID_ITEM)->max('NOMER_VERSI');

        if ($berkas->NOMER_VERSI !== $maxVersi) {
            throw new HttpException(422, 'Hanya versi terkini yang dapat diverifikasi.');
        }

        if ($statusVerifikasi === StatusVerifikasi::REVISI->value && empty($catatan)) {
            throw new HttpException(422, 'Catatan wajib diisi jika status verifikasi adalah revisi.');
        }

        $berkas->STATUS_VERIFIKASI = $statusVerifikasi;
        $berkas->CATATAN = $catatan;
        $berkas->save();

        AuditLogService::log(
            $user->USER_ID,
            "Verifikasi berkas #{$berkas->ID_DETAIL_BERKAS} status: {$statusVerifikasi}",
            'DetailBerkas',
            $berkas->ID_DETAIL_BERKAS
        );

        return $berkas;
    }

    /**
     * Buat keputusan verifikasi (disetujui/ditolak/perlu_perbaikan).
     */
    public function buatKeputusan(User $user, Pengajuan $pengajuan, string $keputusan, ?string $catatan): Pengajuan
    {
        if ($user->pegawai->ID_PEGAWAI === $pengajuan->ID_PEGAWAI) {
            throw new HttpException(403, 'Verifikator tidak boleh memverifikasi pengajuan sendiri.');
        }

        return DB::transaction(function () use ($user, $pengajuan, $keputusan, $catatan) {
            $pengajuan = Pengajuan::lockForUpdate()->findOrFail($pengajuan->ID_PENGAJUAN);

            if ($pengajuan->STATUS_PENGAJUAN !== StatusPengajuan::SEDANG_DIVERIFIKASI->value) {
                throw new HttpException(409, 'Status pengajuan telah berubah.');
            }

            $pengajuan->load(['periodePengajuan.jenisLayanan', 'persyaratanPengajuan.berkasTerkini', 'detailKgb']);

            $layananId = $pengajuan->periodePengajuan->jenisLayanan->ID_LAYANAN;

            $tahapan = TahapanApproval::where('ID_LAYANAN', $layananId)
                ->orderBy('URUTAN')
                ->first();

            if ($user->role->ID_ROLE !== $tahapan->ID_ROLE) {
                throw new HttpException(403, 'Role tidak sesuai tahapan approval.');
            }

            if ($keputusan === KeputusanApproval::DISETUJUI->value) {
                $berkasInvalid = [];

                foreach ($pengajuan->persyaratanPengajuan as $item) {
                    if ($item->WAJIB) {
                        if (!$item->berkasTerkini || $item->berkasTerkini->STATUS_VERIFIKASI !== StatusVerifikasi::VALID->value) {
                            $berkasInvalid[] = $item->ID_ITEM;
                        }
                    }
                }

                if (!empty($berkasInvalid)) {
                    throw ValidationException::withMessages([
                        'berkas' => 'Semua berkas wajib harus berstatus valid sebelum disetujui.',
                    ]);
                }

                $berkasMenunggu = [];

                foreach ($pengajuan->persyaratanPengajuan as $item) {
                    if ($item->berkasTerkini && $item->berkasTerkini->STATUS_VERIFIKASI === StatusVerifikasi::MENUNGGU_VERIFIKASI->value) {
                        $berkasMenunggu[] = $item->ID_ITEM;
                    }
                }

                if (!empty($berkasMenunggu)) {
                    throw ValidationException::withMessages([
                        'berkas' => 'Semua berkas yang diunggah harus sudah diperiksa sebelum disetujui.',
                    ]);
                }

                if (!$pengajuan->detailKgb || !$pengajuan->detailKgb->GAJI_POKOK_LAMA || $pengajuan->detailKgb->GAJI_POKOK_LAMA <= 0) {
                    throw ValidationException::withMessages([
                        'gaji_pokok_lama' => 'Gaji pokok lama harus diisi dan lebih dari 0.',
                    ]);
                }

                $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::DISETUJUI_VERIFIKATOR->value;

                // TMT KGB yang disetujui menjadi TMT KGB terakhir pegawai, sehingga target dan
                // pengingat KGB berikutnya dihitung ulang (hanya maju, tidak pernah mundur).
                $tmtDisetujui = $pengajuan->detailKgb->TMT_KGB_DIAJUKAN;
                if ($tmtDisetujui) {
                    Pegawai::where('ID_PEGAWAI', $pengajuan->ID_PEGAWAI)
                        ->where(function ($q) use ($tmtDisetujui) {
                            $q->whereNull('TMT_KGB_TERAKHIR')
                                ->orWhere('TMT_KGB_TERAKHIR', '<', $tmtDisetujui->toDateString());
                        })
                        ->update(['TMT_KGB_TERAKHIR' => $tmtDisetujui->toDateString()]);
                }
            } elseif ($keputusan === KeputusanApproval::DITOLAK->value) {
                $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::DITOLAK->value;
            } elseif ($keputusan === KeputusanApproval::PERLU_PERBAIKAN->value) {
                $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::PERLU_PERBAIKAN->value;
            }

            $pengajuan->CATATAN_VERIFIKATOR = $catatan;
            $pengajuan->save();

            $log = new ApprovalLog();
            $log->ID_PENGAJUAN = $pengajuan->ID_PENGAJUAN;
            $log->USER_ID = $user->USER_ID;
            $log->ID_APPROVAL = $tahapan->ID_APPROVAL;
            $log->KEPUTUSAN = $keputusan;
            $log->CATATAN = $catatan;
            $log->WAKTU = Carbon::now('Asia/Makassar');
            $log->save();

            AuditLogService::log(
                $user->USER_ID,
                "Keputusan verifikasi pengajuan #{$pengajuan->ID_PENGAJUAN}: {$keputusan}",
                'Pengajuan',
                $pengajuan->ID_PENGAJUAN
            );

            $pemilik = Pegawai::find($pengajuan->ID_PEGAWAI)->user;

            if ($pemilik) {
                $judulNotif = match ($keputusan) {
                    KeputusanApproval::DISETUJUI->value     => 'Pengajuan Disetujui Verifikator',
                    KeputusanApproval::DITOLAK->value       => 'Pengajuan Ditolak',
                    KeputusanApproval::PERLU_PERBAIKAN->value => 'Pengajuan Perlu Perbaikan',
                };

                $pesanNotif = match ($keputusan) {
                    KeputusanApproval::DISETUJUI->value     => 'Pengajuan KGB Anda telah disetujui oleh verifikator dan akan dilanjutkan ke tahap berikutnya.',
                    KeputusanApproval::DITOLAK->value       => 'Pengajuan KGB Anda ditolak oleh verifikator.' . ($catatan ? " Catatan: {$catatan}" : ''),
                    KeputusanApproval::PERLU_PERBAIKAN->value => 'Pengajuan KGB Anda memerlukan perbaikan.' . ($catatan ? " Catatan: {$catatan}" : ''),
                };

                Notifikasi::create([
                    'USER_ID'    => $pemilik->USER_ID,
                    'JUDUL'      => $judulNotif,
                    'PESAN'      => $pesanNotif,
                    'IS_READ'    => false,
                    'CREATED_AT' => Carbon::now('Asia/Makassar'),
                ]);
            }

            return $pengajuan->fresh();
        });
    }

    /**
     * Ambil antrean pengajuan untuk verifikasi.
     */
    public function getAntrean(User $user, array $filters): LengthAwarePaginator
    {
        $query = Pengajuan::query()
            ->whereIn('STATUS_PENGAJUAN', [
                StatusPengajuan::DIAJUKAN->value,
                StatusPengajuan::SEDANG_DIVERIFIKASI->value,
            ]);

        if (!empty($filters['id_periode'])) {
            $query->where('ID_PERIODE', $filters['id_periode']);
        }

        if (!empty($filters['id_unit'])) {
            $query->whereHas('pegawai', function ($q) use ($filters) {
                $q->where('ID_UNIT', $filters['id_unit']);
            });
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('pegawai', function ($q) use ($search) {
                $q->where('NIP', 'like', "%{$search}%")
                  ->orWhere('NAMA_PEGAWAI', 'like', "%{$search}%");
            });
        }

        $query->with(['pegawai.unitKerja', 'pegawai.pangkatGolongan', 'detailKgb', 'periodePengajuan']);

        $query->orderBy('TANGGAL_PENGAJUAN', 'asc');

        $perPage = $filters['per_page'] ?? 15;

        return $query->paginate($perPage);
    }
}
