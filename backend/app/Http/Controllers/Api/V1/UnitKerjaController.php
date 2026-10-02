<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUnitKerjaRequest;
use App\Http\Requests\Admin\UpdateUnitKerjaRequest;
use App\Http\Resources\UnitKerjaResource;
use App\Models\UnitKerja;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UnitKerjaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = UnitKerja::query();

        if ($request->filled('tipe_unit')) {
            $query->where('TIPE_UNIT', $request->input('tipe_unit'));
        }

        $units = $query->orderBy('ID_UNIT')->get();

        return response()->json([
            'data'    => UnitKerjaResource::collection($units),
            'message' => 'Daftar unit kerja berhasil diambil.',
        ], 200);
    }

    public function store(StoreUnitKerjaRequest $request): JsonResponse
    {
        $unit = UnitKerja::create([
            'NAMA_UNIT' => trim($request->input('nama_unit')),
            'TIPE_UNIT' => $request->input('tipe_unit'),
        ]);

        AuditLogService::log(
            Auth::id(),
            "Admin menambahkan unit kerja baru: {$unit->NAMA_UNIT}",
            'UNIT_KERJA',
            $unit->ID_UNIT
        );

        return response()->json([
            'data'    => new UnitKerjaResource($unit),
            'message' => 'Unit kerja berhasil ditambahkan.',
        ], 201);
    }

    public function update(UpdateUnitKerjaRequest $request, int $id): JsonResponse
    {
        $unit = UnitKerja::findOrFail($id);

        if ($request->has('nama_unit')) {
            $unit->NAMA_UNIT = trim($request->input('nama_unit'));
        }

        if ($request->has('tipe_unit')) {
            $unit->TIPE_UNIT = $request->input('tipe_unit');
        }

        $unit->save();

        AuditLogService::log(
            Auth::id(),
            "Admin memperbarui unit kerja: {$unit->NAMA_UNIT}",
            'UNIT_KERJA',
            $unit->ID_UNIT
        );

        return response()->json([
            'data'    => new UnitKerjaResource($unit),
            'message' => 'Unit kerja berhasil diperbarui.',
        ], 200);
    }
}
