<?php

namespace App\Policies;

use App\Models\DetailBerkas;
use App\Models\User;

class DetailBerkasPolicy
{
    /**
     * Pemilik pengajuan, Admin, atau Verifikator boleh lihat/download.
     */
    public function view(User $user, DetailBerkas $detailBerkas): bool
    {
        return $this->canAccess($user, $detailBerkas);
    }

    public function download(User $user, DetailBerkas $detailBerkas): bool
    {
        return $this->canAccess($user, $detailBerkas);
    }

    private function canAccess(User $user, DetailBerkas $detailBerkas): bool
    {
        if (in_array($user->role?->KODE_ROLE, ['ADMN', 'VRFK'])) {
            return true;
        }
        // Load chain: detailBerkas -> persyaratanPengajuan -> pengajuan
        $detailBerkas->loadMissing('persyaratanPengajuan.pengajuan');
        $pengajuan = $detailBerkas->persyaratanPengajuan?->pengajuan;
        if (!$pengajuan || !$user->pegawai) {
            return false;
        }
        return (int) $user->pegawai->ID_PEGAWAI === (int) $pengajuan->ID_PEGAWAI;
    }
}
