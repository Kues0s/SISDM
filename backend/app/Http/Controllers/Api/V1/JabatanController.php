<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreJabatanRequest;
use App\Http\Requests\Admin\UpdateJabatanRequest;
use App\Http\Resources\JabatanResource;
use App\Models\Jabatan;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JabatanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Jabatan::query();

        if ($request->filled('jenis_jabatan')) {
            $query->where('JENIS_JABATAN', $request->input('jenis_jabatan'));
        }

        $jabatans = $query->orderBy('ID_JABATAN')->get();

        return response()->json([
            'data'    => JabatanResource::collection($jabatans),
            'message' => 'Daftar jabatan berhasil diambil.',
        ], 200);
    }

    public function store(StoreJabatanRequest $request): JsonResponse
    {
        $jabatan = Jabatan::create([
            'NAMA_JABATAN'  => trim($request->input('nama_jabatan')),
            'JENIS_JABATAN' => $request->input('jenis_jabatan'),
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan jabatan baru: {$jabatan->NAMA_JABATAN}",
            'JABATAN',
            $jabatan->ID_JABATAN
        );

        return response()->json([
            'data'    => new JabatanResource($jabatan),
            'message' => 'Jabatan berhasil ditambahkan.',
        ], 201);
    }

    public function update(UpdateJabatanRequest $request, int $id): JsonResponse
    {
        $jabatan = Jabatan::findOrFail($id);

        if ($request->has('nama_jabatan')) {
            $jabatan->NAMA_JABATAN = trim($request->input('nama_jabatan'));
        }

        if ($request->has('jenis_jabatan')) {
            $jabatan->JENIS_JABATAN = $request->input('jenis_jabatan');
        }

        $jabatan->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui jabatan: {$jabatan->NAMA_JABATAN}",
            'JABATAN',
            $jabatan->ID_JABATAN
        );

        return response()->json([
            'data'    => new JabatanResource($jabatan),
            'message' => 'Jabatan berhasil diperbarui.',
        ], 200);
    }
}
