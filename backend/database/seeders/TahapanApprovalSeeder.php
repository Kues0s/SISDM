<?php

namespace Database\Seeders;

use App\Models\JenisLayanan;
use App\Models\Role;
use App\Models\TahapanApproval;
use Illuminate\Database\Seeder;

class TahapanApprovalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kgb = JenisLayanan::where('KODE_LAYANAN', 'KGB')->firstOrFail();
        $vrfk = Role::where('KODE_ROLE', 'VRFK')->firstOrFail();

        TahapanApproval::updateOrCreate(
            [
                'ID_LAYANAN' => $kgb->ID_LAYANAN,
                'ID_ROLE'    => $vrfk->ID_ROLE,
            ],
            [
                'URUTAN'     => 1,
                'NAMA_TAHAP' => 'Verifikasi Berkas KGB',
            ]
        );
    }
}
