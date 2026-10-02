<?php

namespace App\Policies;

use App\Models\Pengajuan;
use App\Models\User;

class PengajuanPolicy
{
    /**
     * Kerangka Policy untuk Pengajuan (akan diimplementasikan pada Tahap 3-4).
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Pengajuan $pengajuan): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Pengajuan $pengajuan): bool
    {
        return false;
    }
}
