<?php

namespace Tests\Feature;

use App\Models\ApprovalLog;
use App\Models\DetailBerkas;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\PersyaratanPengajuan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiTest extends TestCase
{
    use DatabaseTransactions;

    private function loginAsPegawai(): User
    {
        $user = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '199203152015021002'))->firstOrFail();
        $this->actingAs($user);
        return $user;
    }

    private function loginAsAdmin(): User
    {
        $user = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '198501012010011001'))->firstOrFail();
        $this->actingAs($user);
        return $user;
    }

    private function loginAsVerifikator(): User
    {
        $user = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '198807202012012003'))->firstOrFail();
        $this->actingAs($user);
        return $user;
    }

    /**
     * Buat draf, upload 4 berkas, update gaji, submit. Return pengajuan ID.
     */
    private function buatDanSubmitPengajuan(): int
    {
        Storage::fake('berkas');
        $pegawaiUser = $this->loginAsPegawai();
        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $resp = $this->postJson('/api/v1/pengajuan', ['id_periode' => $periode->ID_PERIODE]);
        $resp->assertStatus(201);
        $pengajuanId = $resp->json('data.id_pengajuan');

        // Update gaji
        $this->patchJson("/api/v1/pengajuan/{$pengajuanId}/detail-kgb", ['gaji_pokok_lama' => 3500000])
            ->assertStatus(200);

        // Upload berkas per item
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }

        // Submit
        $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit")->assertStatus(200);

        return $pengajuanId;
    }

    private function mulaiVerifikasiSebagaiVrfk(int $pengajuanId): void
    {
        $this->loginAsVerifikator();
        $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/mulai")->assertStatus(200);
    }

    private function verifikasiSemuaBerkasValid(int $pengajuanId): void
    {
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $berkas = DetailBerkas::where('ID_ITEM', $item->ID_ITEM)
                ->orderBy('NOMER_VERSI', 'desc')->first();
            if ($berkas) {
                $this->patchJson("/api/v1/verifikasi/berkas/{$berkas->ID_DETAIL_BERKAS}", [
                    'status_verifikasi' => 'valid',
                    'catatan' => 'Dokumen sesuai.',
                ])->assertStatus(200);
            }
        }
    }

    public function test_verifikator_dapat_lihat_antrean_pengajuan(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->loginAsVerifikator();

        $response = $this->getJson('/api/v1/verifikasi/pengajuan');
        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => [['id_pengajuan', 'status_pengajuan']]]);
    }

    public function test_verifikator_dapat_mulai_verifikasi(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->loginAsVerifikator();

        $response = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/mulai");
        $response->assertStatus(200);
        $response->assertJsonPath('data.status_pengajuan', 'sedang_diverifikasi');

        $this->assertDatabaseHas('PENGAJUAN', [
            'ID_PENGAJUAN' => $pengajuanId,
            'STATUS_PENGAJUAN' => 'sedang_diverifikasi',
        ]);

        // Notifikasi dibuat untuk pemilik
        $pegawai = Pengajuan::find($pengajuanId)->pegawai;
        $pemilik = $pegawai->user;
        $this->assertDatabaseHas('NOTIFIKASI', [
            'USER_ID' => $pemilik->USER_ID,
            'JUDUL' => 'Pengajuan Sedang Diverifikasi',
        ]);
    }

    public function test_u12_verifikator_tidak_bisa_verifikasi_pengajuan_sendiri(): void
    {
        Storage::fake('berkas');

        // Buat pegawai baru yang juga verifikator
        $vrfkRole = Role::where('KODE_ROLE', 'VRFK')->firstOrFail();
        $pegawaiBaru = Pegawai::create([
            'NIP' => '199901011999011001',
            'NAMA_PEGAWAI' => 'Verifikator Pegawai',
            'TEMPAT_LAHIR' => 'Banjarmasin',
            'TGL_LAHIR' => '1999-01-01',
            'JENIS_KELAMIN' => 'laki-laki',
            'TMT_KGB_TERAKHIR' => '2024-01-01',
        ]);
        $vrfkUser = new User();
        $vrfkUser->ID_PEGAWAI = $pegawaiBaru->ID_PEGAWAI;
        $vrfkUser->ID_ROLE = $vrfkRole->ID_ROLE;
        $vrfkUser->USERNAME = 'vrfk_pegawai';
        $vrfkUser->PASSWORD = bcrypt('PasswordDev123!');
        $vrfkUser->save();

        // Buat pengajuan oleh pegawai ini (role PGWI sementara)
        $this->actingAs($vrfkUser);
        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();
        $resp = $this->postJson('/api/v1/pengajuan', ['id_periode' => $periode->ID_PERIODE]);
        $resp->assertStatus(201);
        $pengajuanId = $resp->json('data.id_pengajuan');

        // Upload berkas + submit
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }
        // Update gaji
        $this->patchJson("/api/v1/pengajuan/{$pengajuanId}/detail-kgb", ['gaji_pokok_lama' => 3000000]);
        $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit")->assertStatus(200);

        // Coba mulai verifikasi sendiri
        $response = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/mulai");
        $response->assertStatus(403);
    }

    public function test_verifikator_dapat_verifikasi_berkas_valid(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);

        $item = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->first();
        $berkas = DetailBerkas::where('ID_ITEM', $item->ID_ITEM)->orderBy('NOMER_VERSI', 'desc')->first();

        $response = $this->patchJson("/api/v1/verifikasi/berkas/{$berkas->ID_DETAIL_BERKAS}", [
            'status_verifikasi' => 'valid',
            'catatan' => 'SKP tahun 2025, predikat Baik.',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status_verifikasi', 'valid');
    }

    public function test_verifikator_dapat_verifikasi_berkas_revisi(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);

        $item = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->first();
        $berkas = DetailBerkas::where('ID_ITEM', $item->ID_ITEM)->orderBy('NOMER_VERSI', 'desc')->first();

        $response = $this->patchJson("/api/v1/verifikasi/berkas/{$berkas->ID_DETAIL_BERKAS}", [
            'status_verifikasi' => 'revisi',
            'catatan' => 'SKP tahun 2024, bukan 2025.',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status_verifikasi', 'revisi');
        $response->assertJsonPath('data.catatan', 'SKP tahun 2024, bukan 2025.');
    }

    public function test_u11_revisi_tanpa_catatan_ditolak(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);

        $item = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->first();
        $berkas = DetailBerkas::where('ID_ITEM', $item->ID_ITEM)->orderBy('NOMER_VERSI', 'desc')->first();

        $response = $this->patchJson("/api/v1/verifikasi/berkas/{$berkas->ID_DETAIL_BERKAS}", [
            'status_verifikasi' => 'revisi',
        ]);

        $response->assertStatus(422);
    }

    public function test_u08_persetujuan_ditolak_jika_berkas_belum_semua_valid(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);

        // Verifikasi hanya 3 dari 4 berkas
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items->take(3) as $item) {
            $berkas = DetailBerkas::where('ID_ITEM', $item->ID_ITEM)->orderBy('NOMER_VERSI', 'desc')->first();
            $this->patchJson("/api/v1/verifikasi/berkas/{$berkas->ID_DETAIL_BERKAS}", [
                'status_verifikasi' => 'valid',
                'catatan' => 'OK',
            ])->assertStatus(200);
        }

        // Coba setujui
        $response = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'disetujui',
            'catatan' => 'Setuju',
        ]);

        $response->assertStatus(422);
    }

    public function test_keputusan_perlu_perbaikan_berhasil(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);

        $response = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'perlu_perbaikan',
            'catatan' => 'SKP tidak sesuai tahun.',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status_pengajuan', 'perlu_perbaikan');

        $this->assertDatabaseHas('APPROVAL_LOG', [
            'ID_PENGAJUAN' => $pengajuanId,
            'KEPUTUSAN' => 'perlu_perbaikan',
        ]);

        // Notifikasi dibuat
        $pegawai = Pengajuan::find($pengajuanId)->pegawai;
        $this->assertDatabaseHas('NOTIFIKASI', [
            'USER_ID' => $pegawai->user->USER_ID,
            'JUDUL' => 'Pengajuan Perlu Perbaikan',
        ]);
    }

    public function test_u11_keputusan_tolak_tanpa_catatan_ditolak(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);

        $response = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'ditolak',
        ]);

        $response->assertStatus(422);
    }

    public function test_keputusan_setuju_berhasil_alur_lengkap(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);
        $this->verifikasiSemuaBerkasValid($pengajuanId);

        $response = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'disetujui',
            'catatan' => 'Semua berkas valid dan lengkap.',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status_pengajuan', 'disetujui_verifikator');

        $this->assertDatabaseHas('APPROVAL_LOG', [
            'ID_PENGAJUAN' => $pengajuanId,
            'KEPUTUSAN' => 'disetujui',
        ]);

        // TMT pegawai diperbarui ke TMT KGB yang disetujui
        $pegawai = Pengajuan::find($pengajuanId)->pegawai->fresh();
        $this->assertEquals('2026-02-01', $pegawai->TMT_KGB_TERAKHIR->format('Y-m-d'));
    }

    public function test_keputusan_setuju_berhasil_tanpa_gaji_pokok_lama(): void
    {
        Storage::fake('berkas');
        $this->loginAsPegawai();
        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $resp = $this->postJson('/api/v1/pengajuan', ['id_periode' => $periode->ID_PERIODE]);
        $resp->assertStatus(201);
        $pengajuanId = $resp->json('data.id_pengajuan');

        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }

        $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit")->assertStatus(200);

        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);
        $this->verifikasiSemuaBerkasValid($pengajuanId);

        $response = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'disetujui',
            'catatan' => 'Semua berkas valid tanpa gaji pokok lama.',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status_pengajuan', 'disetujui_verifikator');
    }

    public function test_u13_dua_keputusan_bersamaan_satu_saja_sah(): void
    {
        $pengajuanId = $this->buatDanSubmitPengajuan();
        $this->mulaiVerifikasiSebagaiVrfk($pengajuanId);
        $this->verifikasiSemuaBerkasValid($pengajuanId);

        // Keputusan 1: setuju
        $resp1 = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'disetujui',
            'catatan' => 'OK',
        ]);
        $resp1->assertStatus(200);

        // Keputusan 2: tolak (status sudah berubah)
        $resp2 = $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'ditolak',
            'catatan' => 'Coba tolak',
        ]);
        $resp2->assertStatus(409);

        // Hanya 1 approval log
        $count = ApprovalLog::where('ID_PENGAJUAN', $pengajuanId)->count();
        $this->assertEquals(1, $count);
    }
}
