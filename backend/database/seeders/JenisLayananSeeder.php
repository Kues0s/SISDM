<?php

namespace Database\Seeders;

use App\Models\JenisLayanan;
use Illuminate\Database\Seeder;

class JenisLayananSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        JenisLayanan::updateOrCreate(
            ['KODE_LAYANAN' => 'KGB'],
            [
                'NAMA_LAYANAN'   => 'Kenaikan Gaji Berkala',
                'KATEGORI'       => 'Layanan Kepegawaian',
                'STATUS_LAYANAN' => 'aktif',
            ]
        );
    }
}
