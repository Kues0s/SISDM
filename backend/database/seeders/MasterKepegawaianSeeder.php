<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class MasterKepegawaianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Unit Kerja
        $units = [
            [
                'NAMA_UNIT' => 'BNNP Kalimantan Selatan',
                'TIPE_UNIT' => 'BNNP',
            ],
            [
                'NAMA_UNIT' => 'Bagian Umum BNNP Kalsel',
                'TIPE_UNIT' => 'BNNP',
            ],
            [
                'NAMA_UNIT' => 'BNNK Banjarmasin',
                'TIPE_UNIT' => 'BNNK',
            ],
        ];

        foreach ($units as $unit) {
            UnitKerja::updateOrCreate(
                ['NAMA_UNIT' => $unit['NAMA_UNIT']],
                ['TIPE_UNIT' => $unit['TIPE_UNIT']]
            );
        }

        // 2. Jabatan
        $jabatans = [
            [
                'NAMA_JABATAN'  => 'Kepala Bagian Umum',
                'JENIS_JABATAN' => 'struktural',
            ],
            [
                'NAMA_JABATAN'  => 'Analis SDM Aparatur Ahli Muda',
                'JENIS_JABATAN' => 'fungsional',
            ],
            [
                'NAMA_JABATAN'  => 'Pengadministrasi Kepegawaian',
                'JENIS_JABATAN' => 'pelaksana',
            ],
        ];

        foreach ($jabatans as $jabatan) {
            Jabatan::updateOrCreate(
                ['NAMA_JABATAN' => $jabatan['NAMA_JABATAN']],
                ['JENIS_JABATAN' => $jabatan['JENIS_JABATAN']]
            );
        }

        // 3. Pangkat Golongan
        $pangkats = [
            [
                'NAMA_PANGKAT'   => 'Penata Muda',
                'GOLONGAN_RUANG' => 'III/a',
                'URUTAN_TINGKAT' => 9,
            ],
            [
                'NAMA_PANGKAT'   => 'Penata',
                'GOLONGAN_RUANG' => 'III/c',
                'URUTAN_TINGKAT' => 11,
            ],
            [
                'NAMA_PANGKAT'   => 'Pembina',
                'GOLONGAN_RUANG' => 'IV/a',
                'URUTAN_TINGKAT' => 13,
            ],
        ];

        foreach ($pangkats as $pangkat) {
            PangkatGolongan::updateOrCreate(
                [
                    'NAMA_PANGKAT'   => $pangkat['NAMA_PANGKAT'],
                    'GOLONGAN_RUANG' => $pangkat['GOLONGAN_RUANG'],
                ],
                ['URUTAN_TINGKAT' => $pangkat['URUTAN_TINGKAT']]
            );
        }
    }
}
