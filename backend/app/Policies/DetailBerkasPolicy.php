<?php

namespace App\Policies;

use App\Models\DetailBerkas;
use App\Models\User;

class DetailBerkasPolicy
{
    /**
     * Kerangka Policy untuk DetailBerkas (akan diimplementasikan pada Tahap 3-4).
     */
    public function view(User $user, DetailBerkas $detailBerkas): bool
    {
        return false;
    }

    public function download(User $user, DetailBerkas $detailBerkas): bool
    {
        return false;
    }
}
