<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use DatabaseTransactions;

    protected User $userPegawai;
    protected User $userAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userPegawai = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '199203152015021002'))->firstOrFail();
        $this->userAdmin = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '198501012010011001'))->firstOrFail();
    }

    public function test_get_notifikasi_memerlukan_autentikasi(): void
    {
        $response = $this->getJson('/api/v1/notifikasi');
        $response->assertStatus(401);
    }

    public function test_user_dapat_melihat_daftar_notifikasi_sendiri(): void
    {
        Notifikasi::create([
            'USER_ID' => $this->userPegawai->USER_ID,
            'JUDUL' => 'Uji Notifikasi 1',
            'PESAN' => 'Isi pesan uji 1',
            'IS_READ' => false,
            'CREATED_AT' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->userPegawai)->getJson('/api/v1/notifikasi');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id_notifikasi', 'judul', 'pesan', 'is_read', 'created_at'],
                ],
            ]);
    }

    public function test_user_dapat_menandai_satu_notifikasi_sebagai_dibaca(): void
    {
        $notif = Notifikasi::create([
            'USER_ID' => $this->userPegawai->USER_ID,
            'JUDUL' => 'Uji Baca Tunggal',
            'PESAN' => 'Pesan uji baca tunggal',
            'IS_READ' => false,
            'CREATED_AT' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->userPegawai)
            ->patchJson("/api/v1/notifikasi/{$notif->ID_NOTIFIKASI}/dibaca");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_read', true);

        $this->assertDatabaseHas('NOTIFIKASI', [
            'ID_NOTIFIKASI' => $notif->ID_NOTIFIKASI,
            'IS_READ' => true,
        ]);
    }

    public function test_user_tidak_bisa_menandai_notifikasi_milik_user_lain(): void
    {
        $notifAdmin = Notifikasi::create([
            'USER_ID' => $this->userAdmin->USER_ID,
            'JUDUL' => 'Notif Milik Admin',
            'PESAN' => 'Pesan rahasia admin',
            'IS_READ' => false,
            'CREATED_AT' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->userPegawai)
            ->patchJson("/api/v1/notifikasi/{$notifAdmin->ID_NOTIFIKASI}/dibaca");

        $response->assertStatus(403);
    }

    public function test_user_dapat_menandai_semua_notifikasi_sebagai_dibaca(): void
    {
        Notifikasi::create([
            'USER_ID' => $this->userPegawai->USER_ID,
            'JUDUL' => 'Notif Pegawai 1',
            'PESAN' => 'Pesan 1',
            'IS_READ' => false,
            'CREATED_AT' => Carbon::now(),
        ]);

        Notifikasi::create([
            'USER_ID' => $this->userPegawai->USER_ID,
            'JUDUL' => 'Notif Pegawai 2',
            'PESAN' => 'Pesan 2',
            'IS_READ' => false,
            'CREATED_AT' => Carbon::now(),
        ]);

        $notifAdmin = Notifikasi::create([
            'USER_ID' => $this->userAdmin->USER_ID,
            'JUDUL' => 'Notif Admin Tetap Unread',
            'PESAN' => 'Pesan admin',
            'IS_READ' => false,
            'CREATED_AT' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->userPegawai)
            ->patchJson('/api/v1/notifikasi/baca-semua');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Semua notifikasi berhasil ditandai sebagai dibaca.',
            ]);

        // Pastikan semua notif pegawai menjadi dibaca (IS_READ = true)
        $unreadPegawai = Notifikasi::where('USER_ID', $this->userPegawai->USER_ID)
            ->where('IS_READ', false)
            ->count();
        $this->assertEquals(0, $unreadPegawai);

        // Pastikan notif user lain tidak terpengaruh
        $this->assertDatabaseHas('NOTIFIKASI', [
            'ID_NOTIFIKASI' => $notifAdmin->ID_NOTIFIKASI,
            'IS_READ' => false,
        ]);
    }
}
