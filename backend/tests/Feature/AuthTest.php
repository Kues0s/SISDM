<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('198501012010011001|127.0.0.1');
    }

    /**
     * Uji akses tanpa autentikasi menghasilkan HTTP 401.
     */
    public function test_akses_tanpa_sesi_menghasilkan_401(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
        $this->getJson('/api/v1/me/pegawai')->assertStatus(401);
        $this->patchJson('/api/v1/me/password', [
            'current_password'      => 'secret',
            'password'              => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertStatus(401);
    }

    /**
     * Uji login berhasil dengan kredensial sah, sesi dibuat, profil & role dikembalikan.
     * PASSWORD tidak pernah ada di respons (baik mentah maupun hash).
     */
    public function test_login_berhasil_dan_password_tidak_bocor_di_respons(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'username' => '198501012010011001',
            'password' => 'PasswordDev123!',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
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
                    'pegawai' => [
                        'id_pegawai',
                        'nip',
                        'nama_pegawai',
                        'tmt_kgb_terakhir',
                    ],
                ],
                'message',
            ]);

        // Verifikasi ketat: PASSWORD tidak ada di root atau dalam data
        $content = $response->getContent();
        $this->assertStringNotContainsStringIgnoringCase('PasswordDev123!', $content);
        $this->assertArrayNotHasKey('password', $response->json('data'));
        $this->assertArrayNotHasKey('PASSWORD', $response->json('data'));

        // Verifikasi audit log tercatat
        $user = User::where('USERNAME', '198501012010011001')->first();
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'USER_ID'     => $user->USER_ID,
            'ENTITY_TYPE' => 'USERS',
            'ENTITY_ID'   => $user->USER_ID,
        ]);
    }

    /**
     * Uji login gagal dengan kredensial salah menghasilkan HTTP 401.
     */
    public function test_login_gagal_kredensial_salah_menghasilkan_401(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'username' => '198501012010011001',
            'password' => 'PasswordSalahTotal!',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Nama pengguna atau kata sandi tidak cocok.',
            ]);
    }

    /**
     * Uji pembatasan percobaan login (throttling): setelah 5 kali gagal, permintaan diblokir (429).
     */
    public function test_throttle_login_setelah_banyak_percobaan_gagal(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'username' => '198501012010011001',
                'password' => 'PasswordSalah'.$i,
            ]);
        }

        // Percobaan ke-6 harus ditolak oleh rate limiter (429)
        $response = $this->postJson('/api/v1/auth/login', [
            'username' => '198501012010011001',
            'password' => 'PasswordSalah6',
        ]);

        $response->assertStatus(429);
    }

    /**
     * Skenario U24: Pengguna login, lalu logout -> sesi diinvalirasi dan tidak dapat digunakan lagi.
     */
    public function test_u24_logout_mengakhiri_sesi_dan_tidak_dapat_dipakai_lagi(): void
    {
        // 1. Login
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'username' => '198501012010011001',
            'password' => 'PasswordDev123!',
        ]);
        $loginResponse->assertStatus(200);

        // 2. Akses /me berhasil saat sesi masih aktif
        $this->getJson('/api/v1/me')->assertStatus(200);

        // 3. Logout
        $logoutResponse = $this->postJson('/api/v1/auth/logout');
        $logoutResponse->assertStatus(200)
            ->assertJson(['message' => 'Logout berhasil.']);

        // 4. Akses /me berikutnya harus ditolak (401)
        $meAfterLogout = $this->getJson('/api/v1/me');
        $meAfterLogout->assertStatus(401);
    }

    /**
     * Uji GET /api/v1/me/pegawai mengembalikan profil dan TMT_KGB_TERAKHIR.
     */
    public function test_me_pegawai_mengembalikan_profil_dan_tmt_kgb_terakhir(): void
    {
        $user = User::where('USERNAME', '199203152015021002')->first(); // Pegawai
        $this->actingAs($user);

        $response = $this->getJson('/api/v1/me/pegawai');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id_pegawai',
                    'nip',
                    'nama_pegawai',
                    'tmt_kgb_terakhir',
                    'unit_kerja' => [
                        'id_unit',
                        'nama_unit',
                        'tipe_unit',
                    ],
                    'jabatan' => [
                        'id_jabatan',
                        'nama_jabatan',
                        'jenis_jabatan',
                    ],
                    'pangkat_golongan' => [
                        'id_pangkat',
                        'nama_pangkat',
                        'golongan_ruang',
                        'urutan_tingkat',
                    ],
                ],
                'message',
            ]);

        $this->assertEquals('2024-02-01', $response->json('data.tmt_kgb_terakhir'));
    }

    /**
     * Uji ubah password sendiri (PATCH /api/v1/me/password).
     * - current_password salah = 422.
     * - password baru valid = 200, tercatat di audit, dan dapat digunakan login berikutnya.
     */
    public function test_ubah_password_sendiri_dan_audit_tercatat(): void
    {
        $user = User::where('USERNAME', '199203152015021002')->first();
        $this->actingAs($user);

        // 1. Password saat ini salah
        $failResponse = $this->patchJson('/api/v1/me/password', [
            'current_password'      => 'PasswordKeliru123!',
            'password'              => 'NewPasswordBaru123!',
            'password_confirmation' => 'NewPasswordBaru123!',
        ]);
        $failResponse->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        // 2. Ubah password berhasil
        $successResponse = $this->patchJson('/api/v1/me/password', [
            'current_password'      => 'PasswordDev123!',
            'password'              => 'NewPasswordBaru123!',
            'password_confirmation' => 'NewPasswordBaru123!',
        ]);
        $successResponse->assertStatus(200)
            ->assertJson(['message' => 'Kata sandi berhasil diperbarui.']);

        // 3. Verifikasi hash di database berubah dan cocok dengan kata sandi baru
        $user->refresh();
        $this->assertTrue(Hash::check('NewPasswordBaru123!', $user->PASSWORD));

        // 4. Verifikasi audit log mencatat aksi tanpa membocorkan kata sandi
        $audit = LogAktivitas::where('USER_ID', $user->USER_ID)
            ->where('ENTITY_TYPE', 'USERS')
            ->latest('ID_LOG')
            ->first();

        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('NewPasswordBaru123!', $audit->AKTIVITAS);
        $this->assertStringNotContainsString('PasswordDev123!', $audit->AKTIVITAS);
    }
}
