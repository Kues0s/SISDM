<?php

namespace Database\Seeders;

use App\Models\JenisLayanan;
use App\Models\PeriodePengajuan;
use Illuminate\Database\Seeder;

class PeriodePengajuanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kgb = JenisLayanan::where('KODE_LAYANAN', 'KGB')->firstOrFail();

        PeriodePengajuan::updateOrCreate(
            [
                'ID_LAYANAN'   => $kgb->ID_LAYANAN,
                'TAHUN'        => 2026,
            ],
            [
                'NAMA_PERIODE'   => 'Periode KGB Tahun 2026',
                'STATUS_PERIODE' => 'DIBUKA',
                'DITUTUP_PADA'   => null,
            ]
        );
    }
}
