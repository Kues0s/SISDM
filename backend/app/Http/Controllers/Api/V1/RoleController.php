<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use Illuminate\Http\JsonResponse;

class RoleController extends Controller
{
    /**
     * Tampilkan daftar semua role yang tersedia.
     * GET /roles
     * Diakses oleh semua user terotentikasi (dibutuhkan Admin untuk memilih role saat buat/edit akun).
     */
    public function index(): JsonResponse
    {
        $roles = Role::orderBy('ID_ROLE')->get();

        return response()->json([
            'data'    => RoleResource::collection($roles),
            'message' => 'Daftar role berhasil diambil.',
        ], 200);
    }
}
