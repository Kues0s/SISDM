<?php

namespace Database\Seeders;

use App\Models\JenisLayanan;
use App\Models\PersyaratanMaster;
use Illuminate\Database\Seeder;

class PersyaratanMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kgb = JenisLayanan::where('KODE_LAYANAN', 'KGB')->firstOrFail();

        $items = [
            [
                'URUTAN'           => 1,
                'NAMA_PERSYARATAN' => 'SKP satu tahun sebelumnya',
                'WAJIB'            => true,
            ],
            [
                'URUTAN'           => 2,
                'NAMA_PERSYARATAN' => 'Surat KGB terakhir',
                'WAJIB'            => true,
            ],
            [
                'URUTAN'           => 3,
                'NAMA_PERSYARATAN' => 'Dokumen kenaikan pangkat terakhir',
                'WAJIB'            => true,
            ],
            [
                'URUTAN'           => 4,
                'NAMA_PERSYARATAN' => 'Surat Usulan Kasatker',
                'WAJIB'            => true,
            ],
        ];

        foreach ($items as $item) {
            PersyaratanMaster::updateOrCreate(
                [
                    'ID_LAYANAN'       => $kgb->ID_LAYANAN,
                    'NAMA_PERSYARATAN' => $item['NAMA_PERSYARATAN'],
                ],
                [
                    'WAJIB'            => $item['WAJIB'],
                    'URUTAN'           => $item['URUTAN'],
                ]
            );
        }
    }
}
