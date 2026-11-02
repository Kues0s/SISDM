<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPeriode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePeriodeRequest;
use App\Http\Requests\Admin\UpdatePeriodeRequest;
use App\Http\Resources\PeriodePengajuanResource;
use App\Models\PeriodePengajuan;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PeriodePengajuanController extends Controller
{
    /**
     * Tampilkan daftar periode pengajuan (dapat dibaca oleh semua role terotentikasi).
     */
    public function index(Request $request): JsonResponse
    {
        $query = PeriodePengajuan::with('jenisLayanan');

        if ($request->filled('id_layanan')) {
            $query->where('ID_LAYANAN', $request->input('id_layanan'));
        }

        if ($request->filled('status_periode')) {
            $query->where('STATUS_PERIODE', $request->input('status_periode'));
        }

        if ($request->filled('tahun')) {
            $query->where('TAHUN', $request->input('tahun'));
        }

        $periodes = $query->orderByDesc('TAHUN')->orderBy('ID_PERIODE')->get();

        return response()->json([
            'data'    => PeriodePengajuanResource::collection($periodes),
            'message' => 'Daftar periode pengajuan berhasil diambil.',
        ], 200);
    }

    /**
     * Buat periode pengajuan baru oleh Admin.
     * Validasi: Maksimal SATU periode DIBUKA per layanan.
     */
    public function store(StorePeriodeRequest $request): JsonResponse
    {
        $statusPeriode = $request->input('status_periode', StatusPeriode::DITUTUP->value);

        if ($statusPeriode === StatusPeriode::DIBUKA->value) {
            $activeExists = PeriodePengajuan::where('ID_LAYANAN', $request->input('id_layanan'))
                ->where('STATUS_PERIODE', StatusPeriode::DIBUKA->value)
                ->exists();

            if ($activeExists) {
                return response()->json([
                    'code'    => 'PERIODE_AKTIF_SUDAH_ADA',
                    'message' => 'Layanan ini sudah memiliki periode pengajuan yang sedang dibuka.',
                    'errors'  => [
                        'id_layanan' => ['Layanan ini sudah memiliki periode pengajuan yang sedang dibuka.'],
                    ],
                ], 409);
            }
        }

        $periode = PeriodePengajuan::create([
            'ID_LAYANAN'     => $request->input('id_layanan'),
            'NAMA_PERIODE'   => trim($request->input('nama_periode')),
            'TAHUN'          => (int) $request->input('tahun'),
            'STATUS_PERIODE' => $statusPeriode,
            'DITUTUP_PADA'   => null,
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin membuat periode pengajuan baru: {$periode->NAMA_PERIODE} ({$periode->STATUS_PERIODE})",
            'PERIODE_PENGAJUAN',
            $periode->ID_PERIODE
        );

        $periode->load('jenisLayanan');

        return response()->json([
            'data'    => new PeriodePengajuanResource($periode),
            'message' => 'Periode pengajuan berhasil dibuat.',
        ], 201);
    }

    /**
     * Edit nama/tahun periode pengajuan oleh Admin.
     * PATCH /periode-pengajuan/{id}
     * Hanya boleh jika periode masih berstatus DITUTUP.
     */
    public function update(UpdatePeriodeRequest $request, int $id): JsonResponse
    {
        $periode = PeriodePengajuan::findOrFail($id);

        if ($periode->STATUS_PERIODE === StatusPeriode::DIBUKA->value) {
            return response()->json([
                'code'    => 'PERIODE_SEDANG_DIBUKA',
                'message' => 'Periode yang sedang dibuka tidak dapat diedit. Tutup periode terlebih dahulu.',
            ], 409);
        }

        if ($request->has('nama_periode')) {
            $periode->NAMA_PERIODE = trim($request->input('nama_periode'));
        }

        if ($request->has('tahun')) {
            $periode->TAHUN = (int) $request->input('tahun');
        }

        $periode->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui periode pengajuan: {$periode->NAMA_PERIODE}",
            'PERIODE_PENGAJUAN',
            $periode->ID_PERIODE
        );

        $periode->load('jenisLayanan');

        return response()->json([
            'data'    => new PeriodePengajuanResource($periode),
            'message' => 'Periode pengajuan berhasil diperbarui.',
        ], 200);
    }

    /**
     * Buka periode pengajuan oleh Admin.
     * Menetapkan STATUS_PERIODE = DIBUKA dan DITUTUP_PADA = null.
     * Validasi: Maksimal SATU periode DIBUKA per layanan.
     */
    public function buka(int $id): JsonResponse
    {
        $periode = PeriodePengajuan::findOrFail($id);

        // Periksa apakah ada periode lain pada layanan yang sama yang sedang DIBUKA
        $otherActiveExists = PeriodePengajuan::where('ID_LAYANAN', $periode->ID_LAYANAN)
            ->where('ID_PERIODE', '!=', $periode->ID_PERIODE)
            ->where('STATUS_PERIODE', StatusPeriode::DIBUKA->value)
            ->exists();

        if ($otherActiveExists) {
            return response()->json([
                'code'    => 'PERIODE_AKTIF_SUDAH_ADA',
                'message' => 'Tidak dapat membuka periode. Layanan ini masih memiliki periode lain yang sedang dibuka.',
            ], 409);
        }

        $periode->STATUS_PERIODE = StatusPeriode::DIBUKA->value;
        $periode->DITUTUP_PADA = null;
        $periode->save();

        AuditLogService::log(
            Auth::id(),
            "Admin membuka periode pengajuan: {$periode->NAMA_PERIODE}",
            'PERIODE_PENGAJUAN',
            $periode->ID_PERIODE
        );

        $periode->load('jenisLayanan');

        return response()->json([
            'data'    => new PeriodePengajuanResource($periode),
            'message' => 'Periode pengajuan berhasil dibuka.',
        ], 200);
    }

    /**
     * Tutup periode pengajuan oleh Admin.
     * Menetapkan STATUS_PERIODE = DITUTUP dan DITUTUP_PADA = waktu sekarang (Asia/Makassar).
     */
    public function tutup(int $id): JsonResponse
    {
        $periode = PeriodePengajuan::findOrFail($id);

        $periode->STATUS_PERIODE = StatusPeriode::DITUTUP->value;
        $periode->DITUTUP_PADA = Carbon::now('Asia/Makassar');
        $periode->save();

        AuditLogService::log(
            Auth::id(),
            "Admin menutup periode pengajuan: {$periode->NAMA_PERIODE}",
            'PERIODE_PENGAJUAN',
            $periode->ID_PERIODE
        );

        $periode->load('jenisLayanan');

        return response()->json([
            'data'    => new PeriodePengajuanResource($periode),
            'message' => 'Periode pengajuan berhasil ditutup.',
        ], 200);
    }
}
