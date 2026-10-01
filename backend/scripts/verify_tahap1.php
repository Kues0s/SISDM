<?php
/**
 * Script verifikasi Tahap 1 SiSDM
 * Jalankan: php artisan tinker --execute="require('scripts/verify_tahap1.php');"
 * atau langsung: php scripts/verify_tahap1.php (dari folder backend/)
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

$pass = true;
$results = [];

// ------------------------------------------------------------------
// 1. Hash::check — verifikasi password Admin
// ------------------------------------------------------------------
$admin = User::where('USERNAME', '198501012010011001')->first();
if (!$admin) {
    $results[] = ['TEST' => 'Hash::check (admin)', 'RESULT' => 'GAGAL — user tidak ditemukan'];
    $pass = false;
} else {
    $devPassword = env('SEED_DEV_PASSWORD');
    if (empty($devPassword)) {
       throw new RuntimeException('SEED_DEV_PASSWORD belum diisi di .env');
    }
    $ok = Hash::check($devPassword, $admin->PASSWORD);
    $results[] = ['TEST' => 'Hash::check (admin)', 'RESULT' => $ok ? 'SUKSES' : 'GAGAL'];
    if (!$ok) $pass = false;

    // Pastikan PASSWORD tidak ada di array default toArray()
    $arr = $admin->toArray();
    $noPwd = !array_key_exists('PASSWORD', $arr);
    $results[] = ['TEST' => 'PASSWORD hidden di toArray()', 'RESULT' => $noPwd ? 'SUKSES' : 'GAGAL — PASSWORD bocor!'];
    if (!$noPwd) $pass = false;
}

// ------------------------------------------------------------------
// 2. Relasi Pegawai -> User
// ------------------------------------------------------------------
$pegawai = Pegawai::where('NIP', '198501012010011001')->first();
if (!$pegawai) {
    $results[] = ['TEST' => 'Relasi Pegawai->user', 'RESULT' => 'GAGAL — pegawai tidak ditemukan'];
    $pass = false;
} else {
    $relUser = $pegawai->user;
    $ok = $relUser && $relUser->USER_ID === $admin->USER_ID;
    $results[] = ['TEST' => 'Relasi Pegawai->user', 'RESULT' => $ok ? 'SUKSES (USER_ID=' . $relUser->USER_ID . ')' : 'GAGAL'];
    if (!$ok) $pass = false;
}

// ------------------------------------------------------------------
// 3. Relasi Pengajuan -> PeriodePengajuan -> JenisLayanan
// ------------------------------------------------------------------
$periode = PeriodePengajuan::first();
if (!$periode) {
    $results[] = ['TEST' => 'Relasi Pengajuan->Periode->Layanan', 'RESULT' => 'GAGAL — periode tidak ditemukan'];
    $pass = false;
} else {
    // Buat pengajuan sementara (tidak disimpan, pakai newInstance)
    $pengajuan = new Pengajuan();
    $pengajuan->ID_PEGAWAI = $pegawai->ID_PEGAWAI;
    $pengajuan->ID_PERIODE = $periode->ID_PERIODE;
    $pengajuan->STATUS_PENGAJUAN = 'draft';
    $pengajuan->save();

    // Uji relasi chain
    $layanan = $pengajuan->periodePengajuan->jenisLayanan;
    $ok = $layanan && $layanan->KODE_LAYANAN === 'KGB';
    $results[] = [
        'TEST'   => 'Relasi Pengajuan->Periode->Layanan',
        'RESULT' => $ok ? 'SUKSES (KODE=' . $layanan->KODE_LAYANAN . ', STATUS=' . $layanan->STATUS_LAYANAN . ')' : 'GAGAL',
    ];
    if (!$ok) $pass = false;

    // Hapus pengajuan sementara (bersih-bersih)
    $pengajuan->delete();
    $results[] = ['TEST' => 'Cleanup pengajuan sementara', 'RESULT' => 'SUKSES'];
}

// ------------------------------------------------------------------
// 4. Verifikasi DetailKgb $incrementing = false
// ------------------------------------------------------------------
$detailKgb = new \App\Models\DetailKgb();
$results[] = ['TEST' => 'DetailKgb $incrementing=false', 'RESULT' => $detailKgb->incrementing === false ? 'SUKSES' : 'GAGAL'];
if ($detailKgb->incrementing !== false) $pass = false;

// ------------------------------------------------------------------
// 5. Model User: auth kolom PASSWORD
// ------------------------------------------------------------------
$u = new User();
$authPw = $u->getAuthPasswordName();
$results[] = ['TEST' => 'User::getAuthPasswordName()', 'RESULT' => $authPw === 'PASSWORD' ? 'SUKSES (PASSWORD)' : 'GAGAL (' . $authPw . ')'];
if ($authPw !== 'PASSWORD') $pass = false;

// ------------------------------------------------------------------
// Output
// ------------------------------------------------------------------
echo PHP_EOL;
echo str_pad('', 70, '=') . PHP_EOL;
echo '  VERIFIKASI TAHAP 1 — SiSDM Backend' . PHP_EOL;
echo str_pad('', 70, '=') . PHP_EOL;

$padLen = 45;
foreach ($results as $r) {
    $label = str_pad('  ' . $r['TEST'], $padLen, '.');
    echo $label . ' ' . $r['RESULT'] . PHP_EOL;
}

echo str_pad('', 70, '-') . PHP_EOL;
echo '  HASIL AKHIR: ' . ($pass ? 'SEMUA LULUS' : 'ADA KEGAGALAN — periksa baris GAGAL di atas') . PHP_EOL;
echo str_pad('', 70, '=') . PHP_EOL . PHP_EOL;

exit($pass ? 0 : 1);
