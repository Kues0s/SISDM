<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\DetailKgb;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $userAdmin;
    protected User $userPegawai;
    protected User $userVerifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userPegawai = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '199203152015021002'))->firstOrFail();
        $this->userAdmin = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '198501012010011001'))->firstOrFail();
        $this->userVerifikator = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '198807202012012003'))->firstOrFail();
    }

    public function test_unauthenticated_mendapat_401(): void
    {
        $response = $this->getJson('/api/v1/dashboard');
        $response->assertStatus(401);
    }

    public function test_pegawai_dapat_akses_dashboard_dan_lihat_status_tmt(): void
    {
        $response = $this->actingAs($this->userPegawai)
            ->getJson('/api/v1/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('data.role', 'PGWI')
            ->assertJsonStructure([
                'data' => [
                    'role',
                    'pegawai' => ['id_pegawai', 'nama', 'nip', 'unit_kerja', 'jabatan', 'pangkat_golongan'],
                    'tmt_info' => ['tmt_kgb_terakhir', 'tmt_kgb_diajukan', 'tanggal_pengingat', 'status_dasar', 'siap_diajukan'],
                    'notifikasi_belum_dibaca',
                ],
            ]);

        $pangkatLabel = $response->json('data.pegawai.pangkat_golongan');
        $this->assertNotEmpty($pangkatLabel);
        $this->assertStringNotContainsString('()', $pangkatLabel);
    }

    public function test_verifikator_dapat_akses_dashboard_dan_lihat_antrean(): void
    {
        $periode = PeriodePengajuan::first();

        // Buat pengajuan diajukan dari pegawai uji
        $pengajuan = new Pengajuan();
        $pengajuan->ID_PEGAWAI = $this->userPegawai->ID_PEGAWAI;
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

        $response = $this->actingAs($this->userVerifikator)
            ->getJson('/api/v1/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('data.role', 'VRFK')
            ->assertJsonStructure([
                'data' => [
                    'role',
                    'antrean' => ['diajukan', 'sedang_diverifikasi', 'perlu_perbaikan', 'total_antrean'],
                    'hasil' => ['disetujui', 'ditolak'],
                    'antrean_terbaru',
                    'periode_aktif_count',
                    'notifikasi_belum_dibaca',
                ],
            ]);

        $this->assertGreaterThanOrEqual(1, $response->json('data.antrean.diajukan'));
    }

    public function test_admin_dapat_akses_dashboard_rekap(): void
    {
        $response = $this->actingAs($this->userAdmin)
            ->getJson('/api/v1/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('data.role', 'ADMN')
            ->assertJsonStructure([
                'data' => [
                    'role',
                    'rekap_pegawai' => ['total_pegawai', 'total_users', 'per_unit'],
                    'data_tmt_belum_lengkap' => ['total', 'daftar'],
                    'rekap_pengajuan' => ['draft', 'diajukan', 'sedang_diverifikasi', 'perlu_perbaikan', 'disetujui', 'ditolak', 'total'],
                    'periode_aktif_count',
                    'aktivitas_terbaru',
                    'notifikasi_belum_dibaca',
                ],
            ]);
    }
}
