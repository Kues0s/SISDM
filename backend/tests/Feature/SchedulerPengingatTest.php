<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\DetailKgb;
use App\Models\Jabatan;
use App\Models\LogAktivitas;
use App\Models\Notifikasi;
use App\Models\PangkatGolongan;
use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\PengingatKgbService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SchedulerPengingatTest extends TestCase
{
    use DatabaseTransactions;

    protected Pegawai $pegawai;
    protected User $user;
    protected PengingatKgbService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(PengingatKgbService::class);

        $rolePegawai = Role::where('KODE_ROLE', 'PGWI')->first();
        $unit = UnitKerja::first();
        $jabatan = Jabatan::first();
        $pangkat = PangkatGolongan::first();

        // Pegawai dengan TMT 2024-02-01 -> Target TMT 2026-02-01 -> Tanggal Pengingat 2025-11-01
        $this->pegawai = Pegawai::create([
            'ID_UNIT' => $unit->ID_UNIT,
            'ID_JABATAN' => $jabatan->ID_JABATAN,
            'ID_PANGKAT' => $pangkat->ID_PANGKAT,
            'NIP' => '199102022018011005',
            'NAMA_PEGAWAI' => 'Pegawai Pengingat Test',
            'TMT_KGB_TERAKHIR' => '2024-02-01',
        ]);

        $this->user = new User();
        $this->user->USERNAME = '199102022018011005';
        $this->user->EMAIL = 'pengingat_test@test.local';
        $this->user->ID_ROLE = $rolePegawai->ID_ROLE;
        $this->user->ID_PEGAWAI = $this->pegawai->ID_PEGAWAI;
        $this->user->PASSWORD = bcrypt('secret123');
        $this->user->save();
    }

    public function test_u19_pengingat_berhasil_dikirim_saat_mendekati_target(): void
    {
        // Tanggal simulasi: 2025-11-05 (sudah melewati tanggal pengingat 2025-11-01)
        $simulasiTanggal = Carbon::create(2025, 11, 5);

        $hasil = $this->service->prosesPengingat($simulasiTanggal);

        $this->assertGreaterThanOrEqual(1, $hasil['dikirim']);

        // Verifikasi notifikasi tersimpan
        $this->assertDatabaseHas('NOTIFIKASI', [
            'USER_ID' => $this->user->USER_ID,
            'JUDUL' => 'Pengingat Kenaikan Gaji Berkala (KGB)',
        ]);

        // Verifikasi log aktivitas tercatat
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'ENTITY_TYPE' => 'PEGAWAI',
            'ENTITY_ID' => $this->pegawai->ID_PEGAWAI,
        ]);
    }

    public function test_u19_job_diulang_tidak_membuat_pengingat_ganda(): void
    {
        $simulasiTanggal = Carbon::create(2025, 11, 5);

        // Eksekusi pertama
        $hasil1 = $this->service->prosesPengingat($simulasiTanggal);
        $this->assertGreaterThanOrEqual(1, $hasil1['dikirim']);

        $jumlahNotifSebelum = Notifikasi::where('USER_ID', $this->user->USER_ID)->count();

        // Eksekusi kedua (simulasi job dijalankan ulang)
        $hasil2 = $this->service->prosesPengingat($simulasiTanggal);

        $jumlahNotifSesudah = Notifikasi::where('USER_ID', $this->user->USER_ID)->count();

        // Jumlah notifikasi TIDAK boleh bertambah
        $this->assertEquals($jumlahNotifSebelum, $jumlahNotifSesudah);
    }

    public function test_u17_tmt_kosong_tidak_membuat_pengingat_perkiraan_palsu(): void
    {
        // Ubah TMT menjadi null
        $this->pegawai->TMT_KGB_TERAKHIR = null;
        $this->pegawai->save();

        $simulasiTanggal = Carbon::create(2025, 11, 5);

        $hasil = $this->service->prosesPengingat($simulasiTanggal);

        $this->assertGreaterThanOrEqual(1, $hasil['tmt_kosong']);

        $this->assertDatabaseMissing('NOTIFIKASI', [
            'USER_ID' => $this->user->USER_ID,
        ]);
    }

    public function test_pegawai_dengan_pengajuan_aktif_dilewati(): void
    {
        $periode = PeriodePengajuan::first();

        // Buat pengajuan diajukan untuk target 2026-02-01
        $pengajuan = new Pengajuan();
        $pengajuan->ID_PEGAWAI = $this->pegawai->ID_PEGAWAI;
        $pengajuan->ID_PERIODE = $periode->ID_PERIODE;
        $pengajuan->STATUS_PENGAJUAN = StatusPengajuan::DIAJUKAN->value;
        $pengajuan->TANGGAL_PENGAJUAN = now();
        $pengajuan->save();

        $detailKgb = new DetailKgb();
        $detailKgb->ID_PENGAJUAN = $pengajuan->ID_PENGAJUAN;
        $detailKgb->TMT_KGB_TERAKHIR = '2024-02-01';
        $detailKgb->TMT_KGB_DIAJUKAN = '2026-02-01';
        $detailKgb->GAJI_POKOK_LAMA = 3000000;
        $detailKgb->save();

        $simulasiTanggal = Carbon::create(2025, 11, 5);

        $this->service->prosesPengingat($simulasiTanggal);

        // Tidak boleh dikirim karena sudah ada pengajuan diajukan
        $this->assertDatabaseMissing('NOTIFIKASI', [
            'USER_ID' => $this->user->USER_ID,
        ]);
    }

    public function test_artisan_command_berjalan_sukses(): void
    {
        $this->artisan('kgb:kirim-pengingat', ['--date' => '2025-11-05'])
            ->assertExitCode(0);
    }
}
