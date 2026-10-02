<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\PangkatGolongan;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPangkat;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RiwayatAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pegawaiUser;
    protected Pegawai $pegawai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminUser   = User::where('USERNAME', '198501012010011001')->firstOrFail();
        $this->pegawaiUser = User::where('USERNAME', '199203152015021002')->firstOrFail();
        $this->pegawai     = Pegawai::where('NIP', '199203152015021002')->firstOrFail();
    }

    // ============================================================
    // Poin 7 – Riwayat jabatan & pangkat
    // ============================================================

    public function test_admin_dapat_tambah_dan_patch_riwayat_jabatan(): void
    {
        $this->actingAs($this->adminUser);

        $jabatan = Jabatan::first();
        $pegawaiId = $this->pegawai->ID_PEGAWAI;

        // POST riwayat jabatan
        $storeResponse = $this->postJson("/api/v1/pegawai/{$pegawaiId}/riwayat-jabatan", [
            'id_jabatan'  => $jabatan->ID_JABATAN,
            'tmt_jabatan' => '2020-01-01',
            'nomer_sk'    => 'SK/001/TEST/2020',
            'tanggal_sk'  => '2020-01-15',
        ]);

        $storeResponse->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id_riwayat_jabatan',
                    'id_pegawai',
                    'id_jabatan',
                    'tmt_jabatan',
                    'nomer_sk',
                    'tanggal_sk',
                ],
                'message',
            ]);

        // FILE_SK tidak ada di respons
        $this->assertArrayNotHasKey('file_sk', $storeResponse->json('data'));
        $this->assertArrayNotHasKey('FILE_SK', $storeResponse->json('data'));

        $riwayatId = $storeResponse->json('data.id_riwayat_jabatan');

        // PATCH riwayat jabatan
        $patchResponse = $this->patchJson("/api/v1/riwayat-jabatan/{$riwayatId}", [
            'nomer_sk' => 'SK/001/TEST/2020-PERBAIKAN',
        ]);

        $patchResponse->assertStatus(200)
            ->assertJson(['data' => ['nomer_sk' => 'SK/001/TEST/2020-PERBAIKAN']]);

        // Audit tercatat
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $this->adminUser->USER_ID,
            'ENTITY_TYPE' => 'RIWAYAT_JABATAN',
            'ENTITY_ID'   => $riwayatId,
        ]);
    }

    public function test_admin_dapat_tambah_dan_patch_riwayat_pangkat(): void
    {
        $this->actingAs($this->adminUser);

        $pangkat = PangkatGolongan::first();
        $pegawaiId = $this->pegawai->ID_PEGAWAI;

        // POST riwayat pangkat
        $storeResponse = $this->postJson("/api/v1/pegawai/{$pegawaiId}/riwayat-pangkat", [
            'id_pangkat'  => $pangkat->ID_PANGKAT,
            'tmt_pangkat' => '2021-04-01',
            'nomer_sk'    => 'SK/PANGKAT/001/2021',
            'tanggal_sk'  => '2021-04-10',
        ]);

        $storeResponse->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id_riwayat_pangkat',
                    'id_pegawai',
                    'id_pangkat',
                    'tmt_pangkat',
                    'nomer_sk',
                    'tanggal_sk',
                ],
                'message',
            ]);

        // FILE_SK tidak ada di respons
        $this->assertArrayNotHasKey('file_sk', $storeResponse->json('data'));

        $riwayatId = $storeResponse->json('data.id_riwayat_pangkat');

        // PATCH riwayat pangkat
        $this->patchJson("/api/v1/riwayat-pangkat/{$riwayatId}", [
            'nomer_sk' => 'SK/PANGKAT/001/2021-REV',
        ])->assertStatus(200);

        // Audit tercatat
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $this->adminUser->USER_ID,
            'ENTITY_TYPE' => 'RIWAYAT_PANGKAT',
            'ENTITY_ID'   => $riwayatId,
        ]);
    }

    /** Non-Admin tidak bisa POST riwayat */
    public function test_non_admin_dilarang_tambah_riwayat(): void
    {
        $this->actingAs($this->pegawaiUser);

        $jabatan = Jabatan::first();
        $pegawaiId = $this->pegawai->ID_PEGAWAI;

        $this->postJson("/api/v1/pegawai/{$pegawaiId}/riwayat-jabatan", [
            'id_jabatan'  => $jabatan->ID_JABATAN,
            'tmt_jabatan' => '2020-01-01',
            'nomer_sk'    => 'SK-TIDAK-BOLEH',
            'tanggal_sk'  => '2020-01-01',
        ])->assertStatus(403);
    }

    // ============================================================
    // Poin 8 – Audit log: GET /log-aktivitas Admin-only dengan filter
    // ============================================================

    public function test_admin_dapat_lihat_log_aktivitas_terpagina(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->getJson('/api/v1/log-aktivitas');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id_log',
                        'user_id',
                        'aktivitas',
                        'entity_type',
                        'entity_id',
                        'waktu',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
                'message',
            ]);
    }

    public function test_log_aktivitas_dapat_difilter_by_entity_type(): void
    {
        $this->actingAs($this->adminUser);

        // Catat log dengan entity_type USERS
        \App\Services\AuditLogService::log(
            $this->adminUser->USER_ID,
            'Test filter log entity_type',
            'USERS',
            $this->adminUser->USER_ID
        );

        $response = $this->getJson('/api/v1/log-aktivitas?entity_type=USERS');

        $response->assertStatus(200);

        $items = $response->json('data');
        foreach ($items as $item) {
            $this->assertEquals('USERS', $item['entity_type']);
        }
    }

    public function test_log_aktivitas_dapat_difilter_by_user_id(): void
    {
        $this->actingAs($this->adminUser);

        \App\Services\AuditLogService::log(
            $this->adminUser->USER_ID,
            'Test filter log user_id',
            'USERS',
            $this->adminUser->USER_ID
        );

        $response = $this->getJson('/api/v1/log-aktivitas?user_id=' . $this->adminUser->USER_ID);

        $response->assertStatus(200);

        $items = $response->json('data');
        foreach ($items as $item) {
            $this->assertEquals($this->adminUser->USER_ID, $item['user_id']);
        }
    }

    public function test_non_admin_dilarang_lihat_log_aktivitas(): void
    {
        $this->actingAs($this->pegawaiUser);

        $this->getJson('/api/v1/log-aktivitas')->assertStatus(403);
    }

    /** Audit log tidak menyimpan password atau token */
    public function test_audit_log_tidak_pernah_menyimpan_password_atau_token(): void
    {
        $this->actingAs($this->adminUser);

        // Ambil semua log aktivitas yang ada
        $response = $this->getJson('/api/v1/log-aktivitas');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Verifikasi tidak ada kata sandi atau token dalam respons log
        $this->assertStringNotContainsString('PasswordDev123!', $content);
        $this->assertStringNotContainsString('password_hash', strtolower($content));

        // Verifikasi via database: tidak ada AKTIVITAS yang mengandung string 'password' berbentuk hash
        $logWithSensitive = LogAktivitas::where('AKTIVITAS', 'like', '%$2y$%')->count();
        $this->assertEquals(0, $logWithSensitive, 'Audit log tidak boleh menyimpan bcrypt hash');
    }
}
