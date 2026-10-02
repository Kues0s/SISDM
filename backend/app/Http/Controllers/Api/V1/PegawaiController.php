<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePegawaiRequest;
use App\Http\Requests\Admin\UpdatePegawaiRequest;
use App\Http\Resources\PegawaiResource;
use App\Models\Pegawai;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PegawaiController extends Controller
{
    /**
     * Tampilkan daftar pegawai terpagina dengan filter dan pencarian.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Pegawai::with(['unitKerja', 'jabatan', 'pangkatGolongan']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('NAMA_PEGAWAI', 'like', "%{$search}%")
                    ->orWhere('NIP', 'like', "%{$search}%");
            });
        }

        if ($request->filled('id_unit')) {
            $query->where('ID_UNIT', $request->input('id_unit'));
        }

        if ($request->filled('id_jabatan')) {
            $query->where('ID_JABATAN', $request->input('id_jabatan'));
        }

        if ($request->filled('id_pangkat')) {
            $query->where('ID_PANGKAT', $request->input('id_pangkat'));
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $paginated = $query->paginate($perPage);

        return response()->json([
            'data'    => PegawaiResource::collection($paginated->items()),
            'meta'    => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
            'message' => 'Daftar data pegawai berhasil diambil.',
        ], 200);
    }

    /**
     * Tambah data pegawai baru oleh Admin.
     */
    public function store(StorePegawaiRequest $request): JsonResponse
    {
        $pegawai = Pegawai::create([
            'NIP'              => trim($request->input('nip')),
            'NAMA_PEGAWAI'     => trim($request->input('nama_pegawai')),
            'TEMPAT_LAHIR'     => $request->input('tempat_lahir'),
            'TGL_LAHIR'        => $request->input('tgl_lahir'),
            'JENIS_KELAMIN'    => $request->input('jenis_kelamin'),
            'NOMER_HP'         => $request->input('nomer_hp'),
            'TMT_KGB_TERAKHIR' => $request->input('tmt_kgb_terakhir'),
            'ID_UNIT'          => $request->input('id_unit'),
            'ID_JABATAN'       => $request->input('id_jabatan'),
            'ID_PANGKAT'       => $request->input('id_pangkat'),
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan data pegawai baru: {$pegawai->NAMA_PEGAWAI} ({$pegawai->NIP})",
            'PEGAWAI',
            $pegawai->ID_PEGAWAI
        );

        $pegawai->load(['unitKerja', 'jabatan', 'pangkatGolongan']);

        return response()->json([
            'data'    => new PegawaiResource($pegawai),
            'message' => 'Data pegawai berhasil ditambahkan.',
        ], 201);
    }

    /**
     * Tampilkan detail data pegawai.
     */
    public function show(int $id): JsonResponse
    {
        $pegawai = Pegawai::with(['unitKerja', 'jabatan', 'pangkatGolongan'])->findOrFail($id);

        return response()->json([
            'data'    => new PegawaiResource($pegawai),
            'message' => 'Detail data pegawai berhasil diambil.',
        ], 200);
    }

    /**
     * Perbarui data identitas dan TMT_KGB_TERAKHIR pegawai.
     */
    public function update(UpdatePegawaiRequest $request, int $id): JsonResponse
    {
        $pegawai = Pegawai::findOrFail($id);

        $fieldMapping = [
            'nip'              => 'NIP',
            'nama_pegawai'     => 'NAMA_PEGAWAI',
            'tempat_lahir'     => 'TEMPAT_LAHIR',
            'tgl_lahir'        => 'TGL_LAHIR',
            'jenis_kelamin'    => 'JENIS_KELAMIN',
            'nomer_hp'         => 'NOMER_HP',
            'tmt_kgb_terakhir' => 'TMT_KGB_TERAKHIR',
            'id_unit'          => 'ID_UNIT',
            'id_jabatan'       => 'ID_JABATAN',
            'id_pangkat'       => 'ID_PANGKAT',
        ];

        foreach ($fieldMapping as $requestKey => $columnName) {
            if ($request->has($requestKey)) {
                $val = $request->input($requestKey);
                $pegawai->{$columnName} = is_string($val) ? trim($val) : $val;
            }
        }

        $pegawai->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui data pegawai: {$pegawai->NAMA_PEGAWAI} ({$pegawai->NIP})",
            'PEGAWAI',
            $pegawai->ID_PEGAWAI
        );

        $pegawai->load(['unitKerja', 'jabatan', 'pangkatGolongan']);

        return response()->json([
            'data'    => new PegawaiResource($pegawai),
            'message' => 'Data pegawai berhasil diperbarui.',
        ], 200);
    }
}
