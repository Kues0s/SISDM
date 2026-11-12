<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BerkasController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\JabatanController;
use App\Http\Controllers\Api\V1\JenisLayananController;
use App\Http\Controllers\Api\V1\LaporanController;
use App\Http\Controllers\Api\V1\LogAktivitasController;
use App\Http\Controllers\Api\V1\NotifikasiController;
use App\Http\Controllers\Api\V1\PangkatGolonganController;
use App\Http\Controllers\Api\V1\PegawaiController;
use App\Http\Controllers\Api\V1\PengajuanController;
use App\Http\Controllers\Api\V1\PeriodePengajuanController;
use App\Http\Controllers\Api\V1\PersyaratanMasterController;
use App\Http\Controllers\Api\V1\RiwayatController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\UnitKerjaController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\VerifikasiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - SiSDM Kepegawaian BNNP Kalsel
|--------------------------------------------------------------------------
| Seluruh endpoint bisnis menggunakan prefix /api/v1.
| Autentikasi SPA cookie Sanctum menggunakan /sanctum/csrf-cookie (di luar prefix).
| Tidak ada endpoint DELETE untuk data apa pun.
*/

Route::prefix('v1')->group(function () {

    // 1. Autentikasi Terbuka (Public)
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1'); // Maks 5 percobaan per menit

    // 2. Endpoint Memerlukan Sesi Sah (Semua Role)
    Route::middleware(['auth:sanctum', 'idle-timeout'])->group(function () {

        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/me/password', [AuthController::class, 'updatePassword'])
            ->middleware('throttle:5,1'); // Maks 5 kali ganti password per menit
        Route::get('/me/pegawai', [AuthController::class, 'mePegawai']);

        // Shortcut riwayat milik pegawai yang login (semua role, data milik sendiri)
        Route::get('/me/riwayat-jabatan', [RiwayatController::class, 'meJabatan']);
        Route::get('/me/riwayat-pangkat', [RiwayatController::class, 'mePangkat']);

        // Master data dapat dibaca oleh semua role yang terautentikasi
        Route::get('/unit-kerja', [UnitKerjaController::class, 'index']);
        Route::get('/jabatan', [JabatanController::class, 'index']);
        Route::get('/pangkat-golongan', [PangkatGolonganController::class, 'index']);
        Route::get('/jenis-layanan', [JenisLayananController::class, 'index']);
        Route::get('/persyaratan-master', [PersyaratanMasterController::class, 'index']);
        Route::get('/periode-pengajuan', [PeriodePengajuanController::class, 'index']);

        // Daftar role (semua role bisa baca; dibutuhkan Admin untuk form buat/edit akun)
        Route::get('/roles', [RoleController::class, 'index']);

        // 3. Pengajuan KGB (otorisasi di controller)
        Route::get('/pengajuan', [PengajuanController::class, 'index']);
        Route::post('/pengajuan', [PengajuanController::class, 'store']);
        Route::get('/pengajuan/{id}', [PengajuanController::class, 'show']);
        Route::patch('/pengajuan/{id}/detail-kgb', [PengajuanController::class, 'updateDetailKgb']);
        Route::post('/pengajuan/{id}/submit', [PengajuanController::class, 'submit'])
            ->middleware('throttle:5,1'); // Cegah submit berulang
        Route::post('/pengajuan/{id}/resubmit', [PengajuanController::class, 'resubmit'])
            ->middleware('throttle:5,1');
        Route::get('/pengajuan/{id}/timeline', [PengajuanController::class, 'timeline']);

        // Berkas
        Route::post('/pengajuan/{pengajuanId}/items/{itemId}/berkas', [BerkasController::class, 'upload'])
            ->middleware('throttle:10,1'); // Cegah unggah berulang
        Route::get('/berkas/{id}/download', [BerkasController::class, 'download']);

        // 4. Verifikasi (otorisasi di controller, role VRFK)
        Route::get('/verifikasi/pengajuan', [VerifikasiController::class, 'antrean']);
        Route::post('/verifikasi/pengajuan/{id}/mulai', [VerifikasiController::class, 'mulai']);
        Route::patch('/verifikasi/berkas/{id}', [VerifikasiController::class, 'verifikasiBerkas']);
        Route::post('/verifikasi/pengajuan/{id}/keputusan', [VerifikasiController::class, 'keputusan']);

        // Laporan (role VRFK dan ADMN — otorisasi di controller)
        Route::get('/laporan/kgb-disetujui', [LaporanController::class, 'index']);
        Route::get('/laporan/kgb-disetujui/export', [LaporanController::class, 'export']);

        // Notifikasi (semua role)
        Route::get('/notifikasi', [NotifikasiController::class, 'index']);
        Route::patch('/notifikasi/baca-semua', [NotifikasiController::class, 'tandaiSemuaDibaca']);
        Route::patch('/notifikasi/{id}/dibaca', [NotifikasiController::class, 'tandaiDibaca']);

        // Dashboard (semua role sesuai hak akses)
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Riwayat via ID pegawai (otorisasi di controller: pegawai hanya bisa akses milik sendiri)
        Route::get('/pegawai/{id}/riwayat-jabatan', [RiwayatController::class, 'indexJabatan']);
        Route::get('/pegawai/{id}/riwayat-pangkat', [RiwayatController::class, 'indexPangkat']);

        // 5. Endpoint Khusus Admin (ADMN)
        Route::middleware('role:ADMN')->group(function () {

            // Manajemen Akun Pengguna
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::patch('/users/{id}', [UserController::class, 'update']);
            Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);

            // Manajemen Pegawai
            Route::get('/pegawai', [PegawaiController::class, 'index']);
            Route::post('/pegawai', [PegawaiController::class, 'store']);
            Route::get('/pegawai/{id}', [PegawaiController::class, 'show']);
            Route::patch('/pegawai/{id}', [PegawaiController::class, 'update']);

            // Riwayat Jabatan (write — hanya Admin)
            Route::post('/pegawai/{id}/riwayat-jabatan', [RiwayatController::class, 'storeJabatan']);

            // Riwayat Pangkat (write — hanya Admin)
            Route::post('/pegawai/{id}/riwayat-pangkat', [RiwayatController::class, 'storePangkat']);

            // Perubahan riwayat via ID riwayat
            Route::patch('/riwayat-jabatan/{id}', [RiwayatController::class, 'updateJabatan']);
            Route::patch('/riwayat-pangkat/{id}', [RiwayatController::class, 'updatePangkat']);

            // Master Data (tulis - hanya Admin)
            Route::post('/unit-kerja', [UnitKerjaController::class, 'store']);
            Route::patch('/unit-kerja/{id}', [UnitKerjaController::class, 'update']);

            Route::post('/jabatan', [JabatanController::class, 'store']);
            Route::patch('/jabatan/{id}', [JabatanController::class, 'update']);

            Route::post('/pangkat-golongan', [PangkatGolonganController::class, 'store']);
            Route::patch('/pangkat-golongan/{id}', [PangkatGolonganController::class, 'update']);

            Route::post('/jenis-layanan', [JenisLayananController::class, 'store']);
            Route::patch('/jenis-layanan/{id}', [JenisLayananController::class, 'update']);

            Route::post('/persyaratan-master', [PersyaratanMasterController::class, 'store']);
            Route::patch('/persyaratan-master/{id}', [PersyaratanMasterController::class, 'update']);

            // Periode Pengajuan (tulis - hanya Admin)
            Route::post('/periode-pengajuan', [PeriodePengajuanController::class, 'store']);
            Route::patch('/periode-pengajuan/{id}', [PeriodePengajuanController::class, 'update']);
            Route::post('/periode-pengajuan/{id}/buka', [PeriodePengajuanController::class, 'buka']);
            Route::post('/periode-pengajuan/{id}/tutup', [PeriodePengajuanController::class, 'tutup']);

            // Log Aktivitas
            Route::get('/log-aktivitas', [LogAktivitasController::class, 'index']);
        });
    });
});
