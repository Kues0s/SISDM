<?php

namespace App\Policies;

use App\Models\Pengajuan;
use App\Models\User;

class PengajuanPolicy
{
    /**
     * Pegawai lihat daftar pengajuan milik sendiri.
     * Admin & Verifikator lihat semua.
     */
    public function viewAny(User $user): bool
    {
        return $user->pegawai !== null || in_array($user->role?->KODE_ROLE, ['ADMN', 'VRFK']);
    }

    /**
     * Pemilik, Admin, atau Verifikator boleh lihat detail.
     */
    public function view(User $user, Pengajuan $pengajuan): bool
    {
        if (in_array($user->role?->KODE_ROLE, ['ADMN', 'VRFK'])) {
            return true;
        }
        return $user->pegawai && (int) $user->pegawai->ID_PEGAWAI === (int) $pengajuan->ID_PEGAWAI;
    }

    /**
     * Hanya pegawai yang punya data pegawai boleh buat pengajuan.
     */
    public function create(User $user): bool
    {
        return $user->role?->KODE_ROLE === 'PGWI' && $user->pegawai !== null;
    }

    /**
     * Hanya pemilik pada status draft atau perlu_perbaikan.
     */
    public function update(User $user, Pengajuan $pengajuan): bool
    {
        if (!$user->pegawai || (int) $user->pegawai->ID_PEGAWAI !== (int) $pengajuan->ID_PEGAWAI) {
            return false;
        }
        return in_array($pengajuan->STATUS_PENGAJUAN, ['draft', 'perlu_perbaikan']);
    }

    /**
     * Submit: pemilik pada status draft.
     */
    public function submit(User $user, Pengajuan $pengajuan): bool
    {
        if (!$user->pegawai || (int) $user->pegawai->ID_PEGAWAI !== (int) $pengajuan->ID_PEGAWAI) {
            return false;
        }
        return $pengajuan->STATUS_PENGAJUAN === 'draft';
    }

    /**
     * Resubmit: pemilik pada status perlu_perbaikan.
     */
    public function resubmit(User $user, Pengajuan $pengajuan): bool
    {
        if (!$user->pegawai || (int) $user->pegawai->ID_PEGAWAI !== (int) $pengajuan->ID_PEGAWAI) {
            return false;
        }
        return $pengajuan->STATUS_PENGAJUAN === 'perlu_perbaikan';
    }

    /**
     * Verifikator boleh mulai verifikasi: role VRFK dan bukan pemilik.
     */
    public function verify(User $user, Pengajuan $pengajuan): bool
    {
        if ($user->role?->KODE_ROLE !== 'VRFK') {
            return false;
        }
        if ($user->pegawai && (int) $user->pegawai->ID_PEGAWAI === (int) $pengajuan->ID_PEGAWAI) {
            return false;
        }
        return $pengajuan->STATUS_PENGAJUAN === 'diajukan';
    }

    /**
     * Verifikator boleh membuat keputusan.
     */
    public function decide(User $user, Pengajuan $pengajuan): bool
    {
        if ($user->role?->KODE_ROLE !== 'VRFK') {
            return false;
        }
        if ($user->pegawai && (int) $user->pegawai->ID_PEGAWAI === (int) $pengajuan->ID_PEGAWAI) {
            return false;
        }
        return $pengajuan->STATUS_PENGAJUAN === 'sedang_diverifikasi';
    }
}
