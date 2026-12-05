<?php

namespace Tests\Feature;

use App\Models\DetailBerkas;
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

class BerkasTest extends TestCase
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
     * Login sebagai Verifikator seed (NIP 198807202012012003) dan return User.
     */
    private function loginAsVerifikator(): User
    {
        $user = User::whereHas('pegawai', function ($q) {
            $q->where('NIP', '198807202012012003');
        })->firstOrFail();

        $this->actingAs($user);

        return $user;
    }

    /**
     * Buat draf pengajuan dan return ID + items.
     */
    private function buatDraf(): array
    {
        $periode = PeriodePengajuan::where('NAMA_PERIODE', 'like', '%KGB%')->firstOrFail();

        $createResponse = $this->postJson('/api/v1/pengajuan', [
            'id_periode' => $periode->ID_PERIODE,
        ]);
        $createResponse->assertStatus(201);

        $pengajuanId = $createResponse->json('data.id_pengajuan');
        $items = PersyaratanPengajuan::where('ID_PENGAJUAN', $pengajuanId)->get();

        return [
            'pengajuan_id' => $pengajuanId,
            'items' => $items,
        ];
    }

    public function test_upload_berkas_berhasil_dan_versi_1(): void
    {
        Storage::fake('berkas');

        $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        $response = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
        );

        $response->assertStatus(201);

        $data = $response->json('data');
        $this->assertEquals(1, $data['nomer_versi']);
        $this->assertEquals('menunggu_verifikasi', $data['status_verifikasi']);

        // Assert file exists di storage disk 'berkas'
        $berkas = DetailBerkas::find($data['id_detail_berkas']);
        Storage::disk('berkas')->assertExists($berkas->FILE_PATH);
    }

    public function test_u07_upload_ulang_versi_bertambah(): void
    {
        Storage::fake('berkas');

        $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        // Upload pertama → versi 1
        $response1 = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file1.pdf', 100, 'application/pdf')]
        );
        $response1->assertStatus(201);
        $this->assertEquals(1, $response1->json('data.nomer_versi'));

        // Upload kedua → versi 2
        $response2 = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file2.pdf', 100, 'application/pdf')]
        );
        $response2->assertStatus(201);
        $this->assertEquals(2, $response2->json('data.nomer_versi'));

        // Kedua versi ada di DB (versi lama tidak dihapus)
        $berkasCount = DetailBerkas::where('ID_ITEM', $firstItem->ID_ITEM)->count();
        $this->assertEquals(2, $berkasCount);

        $versi1Exists = DetailBerkas::where('ID_ITEM', $firstItem->ID_ITEM)
            ->where('NOMER_VERSI', 1)
            ->exists();
        $versi2Exists = DetailBerkas::where('ID_ITEM', $firstItem->ID_ITEM)
            ->where('NOMER_VERSI', 2)
            ->exists();
        $this->assertTrue($versi1Exists);
        $this->assertTrue($versi2Exists);
    }

    public function test_upload_tipe_file_tidak_valid_ditolak(): void
    {
        Storage::fake('berkas');

        $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        $response = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file.txt', 100, 'text/plain')]
        );

        $response->assertStatus(422);
    }

    public function test_upload_file_terlalu_besar_ditolak(): void
    {
        Storage::fake('berkas');

        $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        // File > 10MB (10240 KB max, kirim 11000 KB)
        $response = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file.pdf', 11000, 'application/pdf')]
        );

        $response->assertStatus(422);
    }

    public function test_download_berkas_oleh_pemilik_berhasil(): void
    {
        Storage::fake('berkas');

        $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        // Upload berkas
        $uploadResponse = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
        );
        $uploadResponse->assertStatus(201);
        $berkasId = $uploadResponse->json('data.id_detail_berkas');

        // Download
        $response = $this->get("/api/v1/berkas/{$berkasId}/download");

        $response->assertStatus(200);
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_download_berkas_oleh_verifikator_berhasil(): void
    {
        Storage::fake('berkas');

        $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        // Upload berkas
        $uploadResponse = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
        );
        $uploadResponse->assertStatus(201);
        $berkasId = $uploadResponse->json('data.id_detail_berkas');

        // Download sebagai Verifikator
        $this->loginAsVerifikator();
        $response = $this->get("/api/v1/berkas/{$berkasId}/download");

        $response->assertStatus(200);
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_download_berkas_dengan_query_download_attachment(): void
    {
        Storage::fake('berkas');

        $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        // Upload berkas
        $uploadResponse = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
        );
        $uploadResponse->assertStatus(201);
        $berkasId = $uploadResponse->json('data.id_detail_berkas');

        // Download dengan query ?download=1
        $response = $this->get("/api/v1/berkas/{$berkasId}/download?download=1");

        $response->assertStatus(200);
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_download_berkas_oleh_bukan_pemilik_ditolak(): void
    {
        Storage::fake('berkas');

        // Upload sebagai pegawai A
        $userA = $this->loginAsPegawai();
        $draf = $this->buatDraf();
        $pengajuanId = $draf['pengajuan_id'];
        $firstItem = $draf['items']->first();

        $uploadResponse = $this->postJson(
            "/api/v1/pengajuan/{$pengajuanId}/items/{$firstItem->ID_ITEM}/berkas",
            ['file' => UploadedFile::fake()->create('file.pdf', 100, 'application/pdf')]
        );
        $uploadResponse->assertStatus(201);
        $berkasId = $uploadResponse->json('data.id_detail_berkas');

        // Buat pegawai B
        $pegawaiA = $userA->pegawai;
        $pegawaiB = Pegawai::create([
            'ID_UNIT' => $pegawaiA->ID_UNIT,
            'ID_JABATAN' => $pegawaiA->ID_JABATAN,
            'ID_PANGKAT' => $pegawaiA->ID_PANGKAT,
            'NIP' => '199901011999011099',
            'NAMA_PEGAWAI' => 'Pegawai B Berkas Test',
            'TEMPAT_LAHIR' => 'Banjarmasin',
            'TGL_LAHIR' => '1999-01-01',
            'JENIS_KELAMIN' => 'L',
            'NOMER_HP' => '081200000099',
            'TMT_KGB_TERAKHIR' => '2024-01-01',
        ]);

        $rolePgwi = Role::where('KODE_ROLE', 'PGWI')->firstOrFail();
        $userB = new User();
        $userB->USERNAME = 'pegawai_b_berkas';
        $userB->PASSWORD = bcrypt('PasswordDev123!');
        $userB->ID_ROLE = $rolePgwi->ID_ROLE;
        $userB->ID_PEGAWAI = $pegawaiB->ID_PEGAWAI;
        $userB->save();

        // Login pegawai B, coba download berkas pegawai A
        $this->flushSession();
        $this->actingAs($userB);
        $response = $this->get("/api/v1/berkas/{$berkasId}/download");

        $response->assertStatus(403);
    }

    public function test_download_berkas_tanpa_login_mengembalikan_401(): void
    {
        $response = $this->get('/api/v1/berkas/1/download');

        $response->assertStatus(401);
    }
}
