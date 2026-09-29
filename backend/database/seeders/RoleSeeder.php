<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'KODE_ROLE' => 'ADMN',
                'NAMA_ROLE' => 'Admin Kepegawaian',
            ],
            [
                'KODE_ROLE' => 'PGWI',
                'NAMA_ROLE' => 'Pegawai',
            ],
            [
                'KODE_ROLE' => 'VRFK',
                'NAMA_ROLE' => 'Verifikator',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['KODE_ROLE' => $role['KODE_ROLE']],
                ['NAMA_ROLE' => $role['NAMA_ROLE']]
            );
        }
    }
}
