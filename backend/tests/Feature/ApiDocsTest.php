<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    public function test_halaman_dokumentasi_api_dapat_diakses_di_environment_testing(): void
    {
        $response = $this->get('/docs/api');

        $response->assertStatus(200);
        $response->assertSee('SiSDM API Documentation');
    }

    public function test_dokumen_openapi_json_dihasilkan_dengan_benar(): void
    {
        $response = $this->getJson('/docs/api.json');

        $response->assertStatus(200)
            ->assertJsonPath('info.version', '1.0.0')
            ->assertJsonStructure([
                'openapi',
                'info' => ['title', 'version', 'description'],
                'paths',
                'components',
            ]);

        $paths = array_keys($response->json('paths'));
        $this->assertContains('/v1/auth/login', $paths);
        $this->assertContains('/v1/pengajuan', $paths);
        $this->assertContains('/v1/berkas/{id}/download', $paths);
    }
}

