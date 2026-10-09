<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * Dapatkan data ringkasan dashboard sesuai hak akses sesi pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Sesi tidak ditemukan atau kedaluwarsa.',
            ], 401);
        }

        $user->load('role');
        $data = $this->dashboardService->getDashboardData($user);

        return response()->json([
            'data' => $data,
            'message' => 'Data dashboard berhasil diambil.',
        ], 200);
    }
}
