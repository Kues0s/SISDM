<?php

namespace Tests\Feature;

use App\Enums\StatusPeriode;
use App\Models\JenisLayanan;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\PeriodePengajuan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PegawaiMasterTest extends TestCase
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
    // POIN 5 – Pegawai: validasi domain enum, NIP 18 digit
    // ============================================================

    /** Enum di luar domain menghasilkan 422 */
    public function test_enum_jenis_kelamin_di_luar_domain_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->postJson('/api/v1/pegawai', [
            'nip'           => '199901012020011099',
            'nama_pegawai'  => 'Uji Enum Kelamin',
            'jenis_kelamin' => 'wanita',        // bukan laki-laki|perempuan
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['jenis_kelamin']);
    }

    /** NIP bukan 18 digit angka menghasilkan 422 */
    public function test_nip_kurang_dari_18_digit_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->postJson('/api/v1/pegawai', [
            'nip'          => '12345',               // terlalu pendek
            'nama_pegawai' => 'Uji NIP Pendek',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nip']);
    }

    /** NIP dengan karakter non-angka menghasilkan 422 */
    public function test_nip_dengan_huruf_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->postJson('/api/v1/pegawai', [
            'nip'          => 'ABCDE12345678901234',
            'nama_pegawai' => 'Uji NIP Huruf',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nip']);
    }

    /** Admin dapat menambah pegawai baru dengan data valid dan audit tercatat */
    public function test_admin_dapat_tambah_pegawai_valid_dan_audit_tercatat(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->postJson('/api/v1/pegawai', [
            'nip'              => '200001012025011001',
            'nama_pegawai'     => 'Pegawai Baru Test',
            'jenis_kelamin'    => 'laki-laki',
            'nomer_hp'         => '081234567899',
            'tmt_kgb_terakhir' => '2025-01-01',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['id_pegawai', 'nip', 'nama_pegawai'],
                'message',
            ]);

        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $this->adminUser->USER_ID,
            'ENTITY_TYPE' => 'PEGAWAI',
        ]);
    }

    /** Role non-Admin tidak bisa POST /pegawai */
    public function test_pegawai_role_diblokir_dari_tulis_pegawai_403(): void
    {
        $this->actingAs($this->pegawaiUser);

        $this->postJson('/api/v1/pegawai', [
            'nip'          => '200001012025011002',
            'nama_pegawai' => 'Coba Tambah Pegawai',
        ])->assertStatus(403);

        $this->patchJson('/api/v1/pegawai/1', [
            'nama_pegawai' => 'Update Tidak Boleh',
        ])->assertStatus(403);
    }

    /** Enum TIPE_UNIT di luar domain menghasilkan 422 */
    public function test_tipe_unit_di_luar_domain_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->postJson('/api/v1/unit-kerja', [
            'nama_unit' => 'Unit Keliru',
            'tipe_unit' => 'BNNKOTA',   // bukan BNNP|BNNK
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tipe_unit']);
    }

    /** Enum JENIS_JABATAN di luar domain menghasilkan 422 */
    public function test_jenis_jabatan_di_luar_domain_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->postJson('/api/v1/jabatan', [
            'nama_jabatan'  => 'Jabatan Keliru',
            'jenis_jabatan' => 'direktur',  // bukan struktural|fungsional|pelaksana
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['jenis_jabatan']);
    }

    /** STATUS_LAYANAN di luar domain menghasilkan 422 */
    public function test_status_layanan_di_luar_domain_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->postJson('/api/v1/jenis-layanan', [
            'kode_layanan'   => 'TST01',
            'nama_layanan'   => 'Layanan Test',
            'status_layanan' => 'terpakai',  // bukan aktif|nonaktif
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status_layanan']);
    }

    /** WAJIB bukan boolean menghasilkan 422 */
    public function test_wajib_bukan_boolean_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $layanan = JenisLayanan::first();

        $response = $this->postJson('/api/v1/persyaratan-master', [
            'id_layanan'       => $layanan->ID_LAYANAN,
            'nama_persyaratan' => 'Test Persyaratan',
            'wajib'            => 'iya',    // bukan boolean 0|1
            'urutan'           => 1,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['wajib']);
    }

    /** URUTAN negatif menghasilkan 422 */
    public function test_urutan_negatif_menghasilkan_422(): void
    {
        $this->actingAs($this->adminUser);

        $layanan = JenisLayanan::first();

        $response = $this->postJson('/api/v1/persyaratan-master', [
            'id_layanan'       => $layanan->ID_LAYANAN,
            'nama_persyaratan' => 'Test Urutan Negatif',
            'wajib'            => true,
            'urutan'           => -5,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['urutan']);
    }

    /** Semua role dapat membaca daftar master (GET) */
    public function test_semua_role_dapat_membaca_master_data(): void
    {
        $this->actingAs($this->pegawaiUser);

        $this->getJson('/api/v1/unit-kerja')->assertStatus(200);
        $this->getJson('/api/v1/jabatan')->assertStatus(200);
        $this->getJson('/api/v1/pangkat-golongan')->assertStatus(200);
        $this->getJson('/api/v1/jenis-layanan')->assertStatus(200);
        $this->getJson('/api/v1/persyaratan-master')->assertStatus(200);
        $this->getJson('/api/v1/periode-pengajuan')->assertStatus(200);
    }
}
