<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pegawaiUser;
    protected User $verifikatorUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::where('USERNAME', '198501012010011001')->firstOrFail();
        $this->pegawaiUser = User::where('USERNAME', '199203152015021002')->firstOrFail();
        $this->verifikatorUser = User::where('USERNAME', '198807202012012003')->firstOrFail();
    }

    /**
     * Uji otorisasi: Role non-Admin (Pegawai & Verifikator) ditolak HTTP 403 saat mengakses manajemen akun.
     */
    public function test_akses_lintas_role_non_admin_menghasilkan_403(): void
    {
        // 1. Pegawai mencoba akses GET /api/v1/users
        $this->actingAs($this->pegawaiUser);
        $this->getJson('/api/v1/users')->assertStatus(403);
        $this->postJson('/api/v1/users', [])->assertStatus(403);
        $this->patchJson('/api/v1/users/'.$this->adminUser->USER_ID, [])->assertStatus(403);
        $this->postJson('/api/v1/users/'.$this->adminUser->USER_ID.'/reset-password', [])->assertStatus(403);

        // 2. Verifikator mencoba akses GET /api/v1/users
        $this->actingAs($this->verifikatorUser);
        $this->getJson('/api/v1/users')->assertStatus(403);
        $this->postJson('/api/v1/users', [])->assertStatus(403);
    }

    /**
     * Uji Admin dapat melihat daftar akun pengguna terpagina tanpa bocoran password.
     */
    public function test_admin_dapat_melihat_daftar_users_terpagina_tanpa_password(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'user_id',
                        'id_pegawai',
                        'id_role',
                        'username',
                        'email',
                        'role' => [
                            'id_role',
                            'kode_role',
                            'nama_role',
                        ],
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

        $content = $response->getContent();
        $this->assertStringNotContainsString('password', strtolower($content));
    }

    /**
     * Skenario U01:
     * - Admin membuat akun baru (201).
     * - Akun kedua untuk pegawai yang sama DITOLAK (422 / unique).
     * - Akun baru dengan username yang sama DITOLAK (422 / unique).
     * - USERNAME otomatis diisi NIP jika tidak diberikan.
     * - PASSWORD tidak pernah ada di respons.
     */
    public function test_u01_satu_pegawai_satu_akun_dan_username_unik_tanpa_bocoran_password(): void
    {
        $this->actingAs($this->adminUser);

        // Buat data pegawai baru untuk pengujian
        $pegawaiA = Pegawai::create([
            'NIP'              => '199501012020011005',
            'NAMA_PEGAWAI'     => 'Pegawai Uji U01 A',
            'TEMPAT_LAHIR'     => 'Banjarmasin',
            'TGL_LAHIR'        => '1995-01-01',
            'JENIS_KELAMIN'    => 'laki-laki',
            'NOMER_HP'         => '081234567890',
            'TMT_KGB_TERAKHIR' => '2024-01-01',
        ]);

        $rolePegawai = Role::where('KODE_ROLE', 'PGWI')->firstOrFail();

        // 1. Buat akun pertama untuk Pegawai A berhasil (201)
        $createResponse = $this->postJson('/api/v1/users', [
            'id_pegawai' => $pegawaiA->ID_PEGAWAI,
            'id_role'    => $rolePegawai->ID_ROLE,
            'username'   => 'user.pegawai.a',
            'email'      => 'pegawai.a@bnn.go.id',
            'password'   => 'PasswordAwal123!',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'user_id',
                    'id_pegawai',
                    'id_role',
                    'username',
                    'email',
                ],
                'message',
            ]);

        // Verifikasi tidak ada PASSWORD di respons 201
        $this->assertArrayNotHasKey('password', $createResponse->json('data'));
        $this->assertStringNotContainsString('PasswordAwal123!', $createResponse->getContent());

        // 2. Coba buat akun KEDUA untuk pegawai yang sama -> DITOLAK (422)
        $duplicatePegawaiResponse = $this->postJson('/api/v1/users', [
            'id_pegawai' => $pegawaiA->ID_PEGAWAI,
            'id_role'    => $rolePegawai->ID_ROLE,
            'username'   => 'user.pegawai.a2',
            'email'      => 'pegawai.a2@bnn.go.id',
            'password'   => 'PasswordLain123!',
        ]);

        $duplicatePegawaiResponse->assertStatus(422)
            ->assertJsonValidationErrors(['id_pegawai']);

        // 3. Buat pegawai B, lalu coba gunakan USERNAME yang sama ('user.pegawai.a') -> DITOLAK (422)
        $pegawaiB = Pegawai::create([
            'NIP'              => '199602022020022006',
            'NAMA_PEGAWAI'     => 'Pegawai Uji U01 B',
            'TEMPAT_LAHIR'     => 'Martapura',
            'TGL_LAHIR'        => '1996-02-02',
            'JENIS_KELAMIN'    => 'perempuan',
            'NOMER_HP'         => '081234567891',
            'TMT_KGB_TERAKHIR' => '2024-02-01',
        ]);

        $duplicateUsernameResponse = $this->postJson('/api/v1/users', [
            'id_pegawai' => $pegawaiB->ID_PEGAWAI,
            'id_role'    => $rolePegawai->ID_ROLE,
            'username'   => 'user.pegawai.a',
            'email'      => 'pegawai.b@bnn.go.id',
            'password'   => 'PasswordB123!',
        ]);

        $duplicateUsernameResponse->assertStatus(422)
            ->assertJsonValidationErrors(['username']);

        // 4. Buat akun untuk pegawai B dengan username kosong -> Otomatis menggunakan NIP pegawai
        $autoNipResponse = $this->postJson('/api/v1/users', [
            'id_pegawai' => $pegawaiB->ID_PEGAWAI,
            'id_role'    => $rolePegawai->ID_ROLE,
            'username'   => null,
            'email'      => 'pegawai.b@bnn.go.id',
            'password'   => 'PasswordB123!',
        ]);

        $autoNipResponse->assertStatus(201);
        $this->assertEquals((string) $pegawaiB->NIP, $autoNipResponse->json('data.username'));

        // 5. Verifikasi audit log pembuatan akun tercatat
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $this->adminUser->USER_ID,
            'ENTITY_TYPE' => 'USERS',
            'ENTITY_ID'   => $autoNipResponse->json('data.user_id'),
        ]);
    }

    /**
     * Uji Admin memperbarui data akun (PATCH /api/v1/users/{id}) dan pencatatan perubahan role di audit log.
     */
    public function test_admin_memperbarui_akun_dan_perubahan_role_tercatat_di_audit(): void
    {
        $this->actingAs($this->adminUser);

        $roleVerifikator = Role::where('KODE_ROLE', 'VRFK')->firstOrFail();

        $response = $this->patchJson('/api/v1/users/'.$this->pegawaiUser->USER_ID, [
            'username' => 'pegawai.baru.updated',
            'email'    => 'fauzi.updated@bnn.go.id',
            'id_role'  => $roleVerifikator->ID_ROLE,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'username' => 'pegawai.baru.updated',
                    'email'    => 'fauzi.updated@bnn.go.id',
                    'id_role'  => $roleVerifikator->ID_ROLE,
                ],
            ]);

        // Verifikasi audit log mencatat perubahan role
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $this->adminUser->USER_ID,
            'ENTITY_TYPE' => 'USERS',
            'ENTITY_ID'   => $this->pegawaiUser->USER_ID,
        ]);

        $audit = LogAktivitas::where('ENTITY_TYPE', 'USERS')
            ->where('ENTITY_ID', $this->pegawaiUser->USER_ID)
            ->latest('ID_LOG')
            ->first();

        $this->assertStringContainsString('VRFK', $audit->AKTIVITAS);
    }

    /**
     * Uji Admin mereset kata sandi akun pengguna (POST /api/v1/users/{id}/reset-password).
     * - Kata sandi baru ter-hash dan dapat dipakai login.
     * - Kata sandi tidak pernah muncul di log atau di respons.
     */
    public function test_admin_reset_password_dan_tidak_pernah_bocor_di_respons_atau_log(): void
    {
        $this->actingAs($this->adminUser);

        $newPassword = 'PasswordResetSukses123!';

        $response = $this->postJson('/api/v1/users/'.$this->pegawaiUser->USER_ID.'/reset-password', [
            'password'              => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Kata sandi pengguna berhasil direset.']);

        // Verifikasi ketat: Password tidak ada di respons
        $this->assertStringNotContainsString($newPassword, $response->getContent());
        $this->assertArrayNotHasKey('password', $response->json('data'));

        // Verifikasi di database: hash cocok dengan password baru
        $this->pegawaiUser->refresh();
        $this->assertTrue(Hash::check($newPassword, $this->pegawaiUser->PASSWORD));

        // Verifikasi audit log mencatat aksi reset tanpa membocorkan kata sandi
        $audit = LogAktivitas::where('USER_ID', $this->adminUser->USER_ID)
            ->where('ENTITY_TYPE', 'USERS')
            ->where('ENTITY_ID', $this->pegawaiUser->USER_ID)
            ->latest('ID_LOG')
            ->first();

        $this->assertNotNull($audit);
        $this->assertStringNotContainsString($newPassword, $audit->AKTIVITAS);
        $this->assertStringContainsString('mereset kata sandi', strtolower($audit->AKTIVITAS));
    }
}
