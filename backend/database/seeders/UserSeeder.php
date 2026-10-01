<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roleAdmin = Role::where('KODE_ROLE', 'ADMN')->firstOrFail();
        $rolePegawai = Role::where('KODE_ROLE', 'PGWI')->firstOrFail();
        $roleVerifikator = Role::where('KODE_ROLE', 'VRFK')->firstOrFail();

        $unitBnnp = UnitKerja::where('TIPE_UNIT', 'BNNP')->first();
        $jabatanAdmin = Jabatan::where('JENIS_JABATAN', 'struktural')->first();
        $jabatanFungsional = Jabatan::where('JENIS_JABATAN', 'fungsional')->first();
        $jabatanPelaksana = Jabatan::where('JENIS_JABATAN', 'pelaksana')->first();

        $pangkatPenata = PangkatGolongan::where('GOLONGAN_RUANG', 'III/c')->first();
        $pangkatPenataMuda = PangkatGolongan::where('GOLONGAN_RUANG', 'III/a')->first();
        $pangkatPembina = PangkatGolongan::where('GOLONGAN_RUANG', 'IV/a')->first();

        // Read dev password from environment variable (fallback if not set)
        $devPassword = env('SEED_DEV_PASSWORD');
        if (empty($devPassword)) {
            throw new RuntimeException('SEED_DEV_PASSWORD belum diisi di .env');
        }
        $hashedPassword = Hash::make($devPassword);

        // 1. Akun Admin Kepegawaian
        $pegawaiAdmin = Pegawai::updateOrCreate(
            ['NIP' => '198501012010011001'],
            [
                'NAMA_PEGAWAI'     => 'Siti Aminah, S.Kom.',
                'TEMPAT_LAHIR'     => 'Banjarmasin',
                'TGL_LAHIR'        => '1985-01-01',
                'JENIS_KELAMIN'    => 'perempuan',
                'NOMER_HP'         => '081234567801',
                'TMT_KGB_TERAKHIR' => '2023-10-01',
                'ID_UNIT'          => $unitBnnp?->ID_UNIT,
                'ID_JABATAN'       => $jabatanAdmin?->ID_JABATAN,
                'ID_PANGKAT'       => $pangkatPembina?->ID_PANGKAT,
            ]
        );

        $userAdmin = User::firstOrNew(['USERNAME' => '198501012010011001']);
        $userAdmin->ID_PEGAWAI = $pegawaiAdmin->ID_PEGAWAI;
        $userAdmin->ID_ROLE = $roleAdmin->ID_ROLE;
        $userAdmin->USERNAME = '198501012010011001';
        $userAdmin->EMAIL = 'admin.sisdm@bnn.go.id';
        $userAdmin->PASSWORD = $hashedPassword;
        $userAdmin->save();

        // 2. Akun Pegawai Pemohon KGB
        $pegawaiPemohon = Pegawai::updateOrCreate(
            ['NIP' => '199203152015021002'],
            [
                'NAMA_PEGAWAI'     => 'Ahmad Fauzi, S.AP.',
                'TEMPAT_LAHIR'     => 'Banjarbaru',
                'TGL_LAHIR'        => '1992-03-15',
                'JENIS_KELAMIN'    => 'laki-laki',
                'NOMER_HP'         => '081234567802',
                'TMT_KGB_TERAKHIR' => '2024-02-01',
                'ID_UNIT'          => $unitBnnp?->ID_UNIT,
                'ID_JABATAN'       => $jabatanPelaksana?->ID_JABATAN,
                'ID_PANGKAT'       => $pangkatPenataMuda?->ID_PANGKAT,
            ]
        );

        $userPegawai = User::firstOrNew(['USERNAME' => '199203152015021002']);
        $userPegawai->ID_PEGAWAI = $pegawaiPemohon->ID_PEGAWAI;
        $userPegawai->ID_ROLE = $rolePegawai->ID_ROLE;
        $userPegawai->USERNAME = '199203152015021002';
        $userPegawai->EMAIL = 'fauzi.pegawai@bnn.go.id';
        $userPegawai->PASSWORD = $hashedPassword;
        $userPegawai->save();

        // 3. Akun Verifikator Berkas KGB
        $pegawaiVerifikator = Pegawai::updateOrCreate(
            ['NIP' => '198807202012012003'],
            [
                'NAMA_PEGAWAI'     => 'Budi Santoso, S.Sos.',
                'TEMPAT_LAHIR'     => 'Martapura',
                'TGL_LAHIR'        => '1988-07-20',
                'JENIS_KELAMIN'    => 'laki-laki',
                'NOMER_HP'         => '081234567803',
                'TMT_KGB_TERAKHIR' => '2024-04-01',
                'ID_UNIT'          => $unitBnnp?->ID_UNIT,
                'ID_JABATAN'       => $jabatanFungsional?->ID_JABATAN,
                'ID_PANGKAT'       => $pangkatPenata?->ID_PANGKAT,
            ]
        );

        $userVerifikator = User::firstOrNew(['USERNAME' => '198807202012012003']);
        $userVerifikator->ID_PEGAWAI = $pegawaiVerifikator->ID_PEGAWAI;
        $userVerifikator->ID_ROLE = $roleVerifikator->ID_ROLE;
        $userVerifikator->USERNAME = '198807202012012003';
        $userVerifikator->EMAIL = 'budi.verifikator@bnn.go.id';
        $userVerifikator->PASSWORD = $hashedPassword;
        $userVerifikator->save();
    }
}
