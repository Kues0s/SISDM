<?php

namespace Tests\Feature;

use App\Models\ApprovalLog;
use App\Models\DetailBerkas;
use App\Models\Pegawai;
use App\Models\Pengajuan;
use App\Models\PeriodePengajuan;
use App\Models\PersyaratanPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanExportTest extends TestCase
{
    use DatabaseTransactions;

    private function loginAsPegawai(): User
    {
        $user = User::whereHas('pegawai', fn ($q) => $q->where('NIP', '199203152015021002'))->firstOrFail();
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
     * Alur lengkap: buat draf → upload → submit → mulai verifikasi → verifikasi berkas → setujui.
     */
    private function buatAlurLengkapSampaiDisetujui(): int
    {
        Storage::fake('berkas');
        $pegawaiUser = $this->loginAsPegawai();
        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        // Buat draf
        $resp = $this->postJson('/api/v1/pengajuan', ['id_periode' => $periode->ID_PERIODE]);
        $resp->assertStatus(201);
        $pengajuanId = $resp->json('data.id_pengajuan');

        // Update gaji
        $this->patchJson("/api/v1/pengajuan/{$pengajuanId}/detail-kgb", ['gaji_pokok_lama' => 3500000]);

        // Upload berkas
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $this->postJson(
                "/api/v1/pengajuan/{$pengajuanId}/items/{$item->ID_ITEM}/berkas",
                ['file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]
            )->assertStatus(201);
        }

        // Submit
        $this->postJson("/api/v1/pengajuan/{$pengajuanId}/submit")->assertStatus(200);

        // Mulai verifikasi
        $this->loginAsVerifikator();
        $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/mulai")->assertStatus(200);

        // Verifikasi semua berkas valid
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();
        foreach ($items as $item) {
            $berkas = DetailBerkas::where('ID_ITEM', $item->ID_ITEM)->orderBy('NOMER_VERSI', 'desc')->first();
            if ($berkas) {
                $this->patchJson("/api/v1/verifikasi/berkas/{$berkas->ID_DETAIL_BERKAS}", [
                    'status_verifikasi' => 'valid',
                    'catatan' => 'Dokumen sesuai.',
                ])->assertStatus(200);
            }
        }

        // Keputusan setuju
        $this->postJson("/api/v1/verifikasi/pengajuan/{$pengajuanId}/keputusan", [
            'keputusan' => 'disetujui',
            'catatan' => 'Semua berkas valid.',
        ])->assertStatus(200);

        return $pengajuanId;
    }

    public function test_verifikator_dapat_lihat_laporan_kgb_disetujui(): void
    {
        $pengajuanId = $this->buatAlurLengkapSampaiDisetujui();

        $response = $this->getJson('/api/v1/laporan/kgb-disetujui');
        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);

        $data = $response->json('data');
        $this->assertNotEmpty($data);
    }

    public function test_u20_laporan_hanya_tampilkan_disetujui(): void
    {
        $pengajuanId = $this->buatAlurLengkapSampaiDisetujui();

        // Buat pengajuan lain yang masih draft (login kembali sebagai pegawai)
        // Pegawai sudah punya pengajuan TMT sama, jadi skip (duplikat ditolak)

        $response = $this->getJson('/api/v1/laporan/kgb-disetujui');
        $response->assertStatus(200);

        $data = $response->json('data');
        foreach ($data as $item) {
            $this->assertEquals('disetujui_verifikator', $item['status_pengajuan']);
        }
    }

    public function test_u20_export_excel_berhasil(): void
    {
        $pengajuanId = $this->buatAlurLengkapSampaiDisetujui();

        $response = $this->get('/api/v1/laporan/kgb-disetujui/export');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $contentDisposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $contentDisposition);
        $this->assertStringContainsString('KGB_Disetujui_', $contentDisposition);
    }

    public function test_u21_nip_diformat_sebagai_teks_18_digit(): void
    {
        $pengajuanId = $this->buatAlurLengkapSampaiDisetujui();

        $response = $this->getJson('/api/v1/laporan/kgb-disetujui');
        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertNotEmpty($data);

        // NIP harus string 18 digit utuh
        $nip = $data[0]['nip'] ?? null;
        $this->assertIsString($nip);
        $this->assertEquals(18, strlen($nip));
        $this->assertEquals('199203152015021002', $nip);
    }

    public function test_laporan_tidak_ada_duplikat_baris(): void
    {
        $pengajuanId = $this->buatAlurLengkapSampaiDisetujui();

        $response = $this->getJson('/api/v1/laporan/kgb-disetujui');
        $response->assertStatus(200);

        $data = $response->json('data');
        $ids = array_column($data, 'id_pengajuan');
        $this->assertEquals(count($ids), count(array_unique($ids)), 'Ada baris duplikat di laporan.');
    }

    public function test_non_verifikator_tidak_bisa_akses_laporan(): void
    {
        $this->loginAsPegawai();

        $response = $this->getJson('/api/v1/laporan/kgb-disetujui');
        $response->assertStatus(403);
    }

    public function test_non_verifikator_tidak_bisa_export(): void
    {
        $this->loginAsPegawai();

        $response = $this->get('/api/v1/laporan/kgb-disetujui/export');
        $response->assertStatus(403);
    }
}
