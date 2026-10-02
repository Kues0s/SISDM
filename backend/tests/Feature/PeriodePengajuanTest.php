<?php

namespace Tests\Feature;

use App\Enums\StatusPeriode;
use App\Models\JenisLayanan;
use App\Models\LogAktivitas;
use App\Models\PeriodePengajuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PeriodePengajuanTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pegawaiUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminUser   = User::where('USERNAME', '198501012010011001')->firstOrFail();
        $this->pegawaiUser = User::where('USERNAME', '199203152015021002')->firstOrFail();
    }

    // ============================================================
    // Poin 6 – Validasi maks satu periode DIBUKA per layanan
    // ============================================================

    /** Satu periode DIBUKA per layanan: membuka periode kedua untuk layanan yang sama harus ditolak */
    public function test_tidak_boleh_ada_dua_periode_dibuka_untuk_layanan_yang_sama(): void
    {
        $this->actingAs($this->adminUser);

        $layanan = JenisLayanan::first();

        // Buat periode pertama berstatus DIBUKA
        $periodeA = PeriodePengajuan::create([
            'ID_LAYANAN'     => $layanan->ID_LAYANAN,
            'NAMA_PERIODE'   => 'Periode A Test',
            'TAHUN'          => 2025,
            'STATUS_PERIODE' => StatusPeriode::DIBUKA->value,
            'DITUTUP_PADA'   => null,
        ]);

        // Buat periode kedua dan coba BUKA – harus ditolak
        $periodeB = PeriodePengajuan::create([
            'ID_LAYANAN'     => $layanan->ID_LAYANAN,
            'NAMA_PERIODE'   => 'Periode B Test',
            'TAHUN'          => 2025,
            'STATUS_PERIODE' => StatusPeriode::DITUTUP->value,
            'DITUTUP_PADA'   => null,
        ]);

        $response = $this->postJson("/api/v1/periode-pengajuan/{$periodeB->ID_PERIODE}/buka");

        $response->assertStatus(409)
            ->assertJson(['code' => 'PERIODE_AKTIF_SUDAH_ADA']);
    }

    /** POST /periode-pengajuan dengan status DIBUKA saat sudah ada periode DIBUKA → 409 */
    public function test_store_periode_dibuka_ditolak_jika_sudah_ada_periode_aktif(): void
    {
        $this->actingAs($this->adminUser);

        $layanan = JenisLayanan::first();

        // Pastikan ada periode DIBUKA terlebih dahulu
        PeriodePengajuan::create([
            'ID_LAYANAN'     => $layanan->ID_LAYANAN,
            'NAMA_PERIODE'   => 'Periode Aktif Existing',
            'TAHUN'          => 2025,
            'STATUS_PERIODE' => StatusPeriode::DIBUKA->value,
            'DITUTUP_PADA'   => null,
        ]);

        // Coba buat periode baru langsung berstatus DIBUKA
        $response = $this->postJson('/api/v1/periode-pengajuan', [
            'id_layanan'     => $layanan->ID_LAYANAN,
            'nama_periode'   => 'Periode Konflik',
            'tahun'          => 2025,
            'status_periode' => StatusPeriode::DIBUKA->value,
        ]);

        $response->assertStatus(409)
            ->assertJson(['code' => 'PERIODE_AKTIF_SUDAH_ADA']);
    }

    /** Admin menutup periode dan DITUTUP_PADA terisi serta audit tercatat */
    public function test_tutup_periode_mengisi_ditutup_pada_dan_mencatat_audit(): void
    {
        $this->actingAs($this->adminUser);

        $layanan = JenisLayanan::first();

        $periode = PeriodePengajuan::create([
            'ID_LAYANAN'     => $layanan->ID_LAYANAN,
            'NAMA_PERIODE'   => 'Periode Tutup Test',
            'TAHUN'          => 2025,
            'STATUS_PERIODE' => StatusPeriode::DIBUKA->value,
            'DITUTUP_PADA'   => null,
        ]);

        $response = $this->postJson("/api/v1/periode-pengajuan/{$periode->ID_PERIODE}/tutup");

        $response->assertStatus(200)
            ->assertJson(['data' => ['status_periode' => StatusPeriode::DITUTUP->value]]);

        // Verifikasi DITUTUP_PADA terisi di database
        $periode->refresh();
        $this->assertEquals(StatusPeriode::DITUTUP->value, $periode->STATUS_PERIODE);
        $this->assertNotNull($periode->DITUTUP_PADA);

        // Verifikasi audit log
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $this->adminUser->USER_ID,
            'ENTITY_TYPE' => 'PERIODE_PENGAJUAN',
            'ENTITY_ID'   => $periode->ID_PERIODE,
        ]);
    }

    /** Membuka kembali periode yang sudah ditutup berhasil jika tidak ada periode aktif lain */
    public function test_buka_periode_yang_sudah_ditutup_berhasil_dan_audit_tercatat(): void
    {
        $this->actingAs($this->adminUser);

        $layanan = JenisLayanan::first();

        // Pastikan tidak ada periode DIBUKA untuk layanan ini
        PeriodePengajuan::where('ID_LAYANAN', $layanan->ID_LAYANAN)
            ->where('STATUS_PERIODE', StatusPeriode::DIBUKA->value)
            ->update(['STATUS_PERIODE' => StatusPeriode::DITUTUP->value, 'DITUTUP_PADA' => now()]);

        $periode = PeriodePengajuan::create([
            'ID_LAYANAN'     => $layanan->ID_LAYANAN,
            'NAMA_PERIODE'   => 'Periode Buka Ulang Test',
            'TAHUN'          => 2024,
            'STATUS_PERIODE' => StatusPeriode::DITUTUP->value,
            'DITUTUP_PADA'   => now(),
        ]);

        $response = $this->postJson("/api/v1/periode-pengajuan/{$periode->ID_PERIODE}/buka");

        $response->assertStatus(200)
            ->assertJson(['data' => ['status_periode' => StatusPeriode::DIBUKA->value]]);

        $periode->refresh();
        $this->assertEquals(StatusPeriode::DIBUKA->value, $periode->STATUS_PERIODE);
        $this->assertNull($periode->DITUTUP_PADA);

        // Verifikasi audit log
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $this->adminUser->USER_ID,
            'ENTITY_TYPE' => 'PERIODE_PENGAJUAN',
            'ENTITY_ID'   => $periode->ID_PERIODE,
        ]);
    }

    /** Role non-Admin hanya bisa membaca periode, tidak bisa tulis */
    public function test_non_admin_dapat_baca_tapi_tidak_bisa_tulis_periode(): void
    {
        $this->actingAs($this->pegawaiUser);

        $layanan = JenisLayanan::first();

        // Baca OK
        $this->getJson('/api/v1/periode-pengajuan')->assertStatus(200);

        // Tulis ditolak
        $this->postJson('/api/v1/periode-pengajuan', [
            'id_layanan'   => $layanan->ID_LAYANAN,
            'nama_periode' => 'Coba Buat',
            'tahun'        => 2025,
        ])->assertStatus(403);
    }

    /** Tahun di luar range menghasilkan 422 */
    public function test_tahun_di_luar_range_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $layanan = JenisLayanan::first();

        $this->postJson('/api/v1/periode-pengajuan', [
            'id_layanan'   => $layanan->ID_LAYANAN,
            'nama_periode' => 'Periode Tahun Keliru',
            'tahun'        => 1990,  // di bawah min:2000
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['tahun']);
    }
}
