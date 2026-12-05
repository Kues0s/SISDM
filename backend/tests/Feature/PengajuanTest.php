<?php

namespace Tests\Feature;

use App\Models\DetailBerkas;
use App\Models\DetailKgb;
use App\Models\JenisLayanan;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\PersyaratanMaster;
use App\Models\PersyaratanPengajuan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengajuanTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Login sebagai Pegawai seed (NIP 199203152015021002) dan return User.
     */
    private function loginAsPegawai(): User
    {
        $user = User::whereHas('pegawai', function ($q) {
            $q->where('NIP', '199203152015021002');
        })->firstOrFail();

        $this->actingAs($user);

        return $user;
    }

    /**
     * Login sebagai Admin seed (NIP 198501012010011001) dan return User.
     */
    private function loginAsAdmin(): User
    {
        $user = User::whereHas('pegawai', function ($q) {
            $q->where('NIP', '198501012010011001');
        })->firstOrFail();

        $this->actingAs($user);

        return $user;
    }

    /**
     * Upload fake PDF ke setiap item persyaratan wajib.
     */
    private function buatDrafDanUploadBerkas(int $pengajuanId, $items): void
    {
        Storage::fake('berkas');

        foreach ($items as $item) {
            $this->postJson("/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas", [
                'file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf'),
            ]);
        }
    }

    public function test_pegawai_membuat_draf_pengajuan_berhasil(): void
    {
        $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $response = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);

        $response->assertStatus(201);

        $data = $response->json('data');

        $this->assertArrayHasKey('id_pengajuan', $data);
        $this->assertEquals('draft', $data['status_pengajuan']);
        $this->assertArrayHasKey('detail_kgb', $data);
        $this->assertEquals('2024-02-01', $data['detail_kgb']['tmt_kgb_terakhir']);
        $this->assertEquals('2026-02-01', $data['detail_kgb']['tmt_kgb_diajukan']);
        $this->assertNull($data['detail_kgb']['gaji_pokok_lama']);

        $this->assertCount(4, $data['persyaratan_pengajuan']);
        foreach ($data['persyaratan_pengajuan'] as $item) {
            $this->assertTrue($item['wajib']);
        }

        $this->assertDatabaseHas('PENGAJUAN', [
            'ID_PENGAJUAN' => $data['id_pengajuan'],
            'STATUS_PENGAJUAN' => 'draft',
        ]);

        $this->assertDatabaseHas('DETAIL_KGB', [
            'ID_PENGAJUAN' => $data['id_pengajuan'],
        ]);

        $this->assertDatabaseCount('PERSYARATAN_PENGAJUAN', PersyaratanPengajuan::where('ID_PENGAJUAN', $data['id_pengajuan'])->count());
    }

    public function test_pegawai_update_gaji_pokok_lama(): void
    {
        $user = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanId = $createResponse->json('data.id_pengajuan');

        $response = $this->patchJson("/api/v1/pengajuan/{$pengajuanId}/detail-kgb", [
            'gaji_pokok_lama' => 3500000,
        ]);

        $response->assertStatus(200);
        $this->assertEquals(3500000, $response->json('data.gaji_pokok_lama'));

        $this->assertDatabaseHas('DETAIL_KGB', [
            'ID_PENGAJUAN' => $pengajuanId,
            'GAJI_POKOK_LAMA' => 3500000,
        ]);
    }

    public function test_u03_draf_tanpa_berkas_bisa_disimpan_submit_ditolak(): void
    {
        $user = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanId = $createResponse->json('data.id_pengajuan');

        // Update gaji
        $this->patchJson("/api/v1/pengajuan/{$pengajuanId}/detail-kgb", [
            'gaji_pokok_lama' => 3500000,
        ])->assertStatus(200);

        // Submit tanpa berkas
        $response = $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit");

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('persyaratan');

        // Assert masih berisi kata "berkas wajib" (case insensitive check via json content)
        $content = $response->getContent();
        $this->assertStringContainsStringIgnoringCase('berkas wajib', $content);

        // Draf tetap draft
        $this->assertDatabaseHas('PENGAJUAN', [
            'ID_PENGAJUAN' => $pengajuanId,
            'STATUS_PENGAJUAN' => 'draft',
        ]);
    }

    public function test_submit_berhasil_dengan_berkas_lengkap(): void
    {
        Storage::fake('berkas');

        $user = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanId = $createResponse->json('data.id_pengajuan');

        // Upload berkas per item wajib
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        $this->assertCount(4, $items);

        foreach ($items as $item) {
            $uploadResponse = $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
            );
            $uploadResponse->assertStatus(201);
        }

        // Submit
        $response = $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit");

        $response->assertStatus(200);
        $this->assertEquals('diajukan', $response->json('data.status_pengajuan'));

        // Assert TANGGAL_PENGAJUAN terisi
        $pengajuan = Pengajuan::find($pengajuanId);
        $this->assertNotNull($pengajuan->TANGGAL_PENGAJUAN);

        // Assert semua item DIBEKUKAN_PADA terisi
        $itemsAfter = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($itemsAfter as $item) {
            $this->assertNotNull($item->DIBEKUKAN_PADA, "Item {$item->NAMA_PERSYARATAN} harus dibekukan.");
        }

        // Assert LOG_AKTIVITAS tercatat
        $this->assertDatabaseHas('LOG_AKTIVITAS', [
            'ENTITY_TYPE' => 'Pengajuan',
            'ENTITY_ID' => $pengajuanId,
        ]);
    }

    public function test_u09_submit_ditolak_jika_periode_tutup(): void
    {
        Storage::fake('berkas');

        $pegawaiUser = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        // Buat draf
        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanId = $createResponse->json('data.id_pengajuan');

        // Upload berkas lengkap
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }

        // Tutup periode sebagai admin
        $this->loginAsAdmin();
        $this->postJson("/api/v1/periode-pengajuan/{$periode->ID_PERIODE}/tutup")
            ->assertSuccessful();

        // Submit sebagai pegawai
        $this->actingAs($pegawaiUser);
        $response = $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit");

        $response->assertStatus(422);
        $content = $response->getContent();
        $this->assertStringContainsStringIgnoringCase('periode', $content);
    }

    public function test_u02_pegawai_tidak_bisa_akses_pengajuan_pegawai_lain(): void
    {
        // Buat pengajuan sebagai pegawai A
        $userA = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanIdA = $createResponse->json('data.id_pengajuan');

        // Buat pegawai B dan user B
        $pegawaiA = $userA->pegawai;
        $pegawaiB = Pegawai::create([
            'ID_UNIT' => $pegawaiA->ID_UNIT,
            'ID_JABATAN' => $pegawaiA->ID_JABATAN,
            'ID_PANGKAT' => $pegawaiA->ID_PANGKAT,
            'NIP' => '199901011999011001',
            'NAMA_PEGAWAI' => 'Pegawai Baru Test',
            'TEMPAT_LAHIR' => 'Banjarmasin',
            'TGL_LAHIR' => '1999-01-01',
            'JENIS_KELAMIN' => 'L',
            'NOMER_HP' => '081200000000',
            'TMT_KGB_TERAKHIR' => '2024-01-01',
        ]);

        $rolePgwi = Role::where('KODE_ROLE', 'PGWI')->firstOrFail();
        $userB = new User();
        $userB->USERNAME = 'pegawai_b_test';
        $userB->PASSWORD = bcrypt('PasswordDev123!');
        $userB->ID_ROLE = $rolePgwi->ID_ROLE;
        $userB->ID_PEGAWAI = $pegawaiB->ID_PEGAWAI;
        $userB->save();

        // Login sebagai pegawai B dan akses pengajuan A
        $this->flushSession();
        $this->actingAs($userB);
        $response = $this->getJson("/api/v1/pengajuan/{$pengajuanIdA}");

        $response->assertStatus(403);
    }

    public function test_u14_duplikat_pengajuan_tmt_sama_ditolak(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Storage::fake('berkas');

        $user = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        // Draf 1 - submit berhasil
        $create1 = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $create1->assertStatus(201);
        $id1 = $create1->json('data.id_pengajuan');

        $items1 = PersyaratanPengajuan::where('ID_PENGAJUAN', $id1)->get();
        foreach ($items1 as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$id1}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }
        $this->postJson("/api/v1/pengajuan/{$id1}/submit")->assertStatus(200);

        // Draf 2 - submit harus ditolak (duplikat TMT)
        $create2 = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $create2->assertStatus(201);
        $id2 = $create2->json('data.id_pengajuan');

        $items2 = PersyaratanPengajuan::where('ID_PENGAJUAN', $id2)->get();
        foreach ($items2 as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$id2}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }

        $response = $this->postJson("/api/v1/pengajuan/{$id2}/submit");

        $response->assertStatus(409);
        $content = $response->getContent();
        $containsDuplikat = str_contains(strtolower($content), 'duplikat')
            || str_contains(strtolower($content), 'sudah ada');
        $this->assertTrue($containsDuplikat, "Response harus berisi 'duplikat' atau 'sudah ada'.");
    }

    public function test_u05_master_berubah_sebelum_submit_draf_sinkron(): void
    {
        Storage::fake('berkas');

        $pegawaiUser = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        // Buat draf (4 item)
        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanId = $createResponse->json('data.id_pengajuan');

        $itemsBefore = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->count();
        $this->assertEquals(4, $itemsBefore);

        // Admin tambah persyaratan master baru
        $this->loginAsAdmin();
        $this->postJson('/api/v1/persyaratan-master', [
            'id_layanan' => $periode->ID_LAYANAN,
            'nama_persyaratan' => 'Surat Tambahan Test',
            'wajib' => true,
            'urutan' => 5,
        ])->assertStatus(201);

        // Submit draf → sinkronisasi, tapi akan gagal karena item baru belum punya berkas
        $this->actingAs($pegawaiUser);
        $response = $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit");

        // Submit gagal karena berkas wajib belum lengkap (item baru)
        $response->assertStatus(422);

        // Setelah sinkronisasi, persyaratan harus bertambah jadi 5
        $itemsAfter = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->count();
        $this->assertEquals(5, $itemsAfter);
    }

    public function test_u06_master_berubah_setelah_submit_snapshot_tetap(): void
    {
        Storage::fake('berkas');

        $pegawaiUser = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        // Buat draf dan submit berhasil
        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanId = $createResponse->json('data.id_pengajuan');

        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }

        $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit")->assertStatus(200);

        // Ambil nama persyaratan pertama sebelum perubahan
        $firstItem = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)
            ->orderBy('URUTAN')
            ->first();
        $namaAwal = $firstItem->NAMA_PERSYARATAN;

        // Admin ubah nama persyaratan master
        $this->loginAsAdmin();
        $this->patchJson("/api/v1/persyaratan-master/{$firstItem->ID_PERSYARATAN}", [
            'nama_persyaratan' => 'Nama Diubah Setelah Submit',
        ])->assertSuccessful();

        // Verifikasi master berubah
        $master = PersyaratanMaster::find($firstItem->ID_PERSYARATAN);
        $this->assertEquals('Nama Diubah Setelah Submit', $master->NAMA_PERSYARATAN);

        // GET pengajuan - snapshot harus tetap
        $this->actingAs($pegawaiUser);
        $response = $this->getJson("/api/v1/pengajuan/{$pengajuanId}");
        $response->assertStatus(200);

        // Cek nama persyaratan di pengajuan TIDAK berubah (snapshot)
        $persyaratanData = $response->json('data.persyaratan_pengajuan');
        $namaSnapshot = collect($persyaratanData)
            ->sortBy('urutan')
            ->first();

        $this->assertEquals($namaAwal, $namaSnapshot['nama_persyaratan']);
        $this->assertNotEquals('Nama Diubah Setelah Submit', $namaSnapshot['nama_persyaratan']);
    }

    public function test_list_pengajuan_pegawai_hanya_milik_sendiri(): void
    {
        $user = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        // Buat pengajuan
        $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ])->assertStatus(201);

        // GET list
        $response = $this->getJson('/api/v1/pengajuan');
        $response->assertStatus(200);

        $pegawaiId = $user->pegawai->ID_PEGAWAI;
        $dataItems = $response->json('data');

        $this->assertNotEmpty($dataItems);
        foreach ($dataItems as $item) {
            $this->assertEquals($pegawaiId, $item['id_pegawai']);
        }
    }

    public function test_timeline_pengajuan(): void
    {
        Storage::fake('berkas');

        $user = $this->loginAsPegawai();

        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        // Buat draf, upload berkas, submit
        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);
        $pengajuanId = $createResponse->json('data.id_pengajuan');

        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }

        $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit")->assertStatus(200);

        // GET timeline
        $response = $this->getJson("/api/v1/pengajuan/{$pengajuanId}/timeline");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertIsArray($data);
        $this->assertGreaterThanOrEqual(1, count($data));
    }
}
