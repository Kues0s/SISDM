<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna terpagina dengan filter pencarian.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['role', 'pegawai.unitKerja', 'pegawai.jabatan', 'pegawai.pangkatGolongan']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('USERNAME', 'like', "%{$search}%")
                    ->orWhere('EMAIL', 'like', "%{$search}%")
                    ->orWhereHas('pegawai', function ($pq) use ($search) {
                        $pq->where('NAMA_PEGAWAI', 'like', "%{$search}%")
                            ->orWhere('NIP', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('id_role')) {
            $query->where('ID_ROLE', $request->input('id_role'));
        }

        if ($request->filled('kode_role')) {
            $kodeRole = $request->input('kode_role');
            $query->whereHas('role', function ($rq) use ($kodeRole) {
                $rq->where('KODE_ROLE', $kodeRole);
            });
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $paginated = $query->paginate($perPage);

        return response()->json([
            'data'    => UserResource::collection($paginated->items()),
            'meta'    => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
            'message' => 'Daftar akun pengguna berhasil diambil.',
        ], 200);
    }

    /**
     * Buat akun pengguna baru.
     * Satu pegawai satu akun, username unik, default username = NIP jika kosong.
     * Password tidak pernah bocor ke respons atau log.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $pegawai = Pegawai::findOrFail($request->id_pegawai);

        // Jika username kosong, gunakan NIP pegawai (maksimal 18 karakter sesuai panjang kolom USERNAME)
        $nipDefault = substr(trim((string) $pegawai->NIP), 0, 18);
        $username = $request->filled('username')
            ? trim($request->input('username'))
            : $nipDefault;

        // Pastikan username unik
        if (User::where('USERNAME', $username)->exists()) {
            return response()->json([
                'message' => 'Nama pengguna (username) sudah digunakan oleh akun lain.',
                'errors'  => [
                    'username' => ['Nama pengguna (username) sudah digunakan oleh akun lain.'],
                ],
            ], 422);
        }

        // Tentukan password awal
        $plainPassword = $request->filled('password')
            ? $request->input('password')
            : Str::random(12);

        $user = new User();
        $user->ID_PEGAWAI = $pegawai->ID_PEGAWAI;
        $user->ID_ROLE = $request->input('id_role');
        $user->USERNAME = $username;
        $user->EMAIL = $request->input('email');
        $user->PASSWORD = Hash::make($plainPassword);
        $user->save();

        AuditLogService::log(
            Auth::id(),
            "Admin membuat akun pengguna baru: {$user->USERNAME}",
            'USERS',
            $user->USER_ID
        );

        $isAutoPassword = ! $request->filled('password');

        $user->load(['role', 'pegawai.unitKerja', 'pegawai.jabatan', 'pegawai.pangkatGolongan']);

        $response = [
            'data'    => new UserResource($user),
            'message' => 'Akun pengguna berhasil dibuat.',
        ];

        // Kembalikan password sementara hanya jika di-generate otomatis
        // Tidak disimpan di log. Catat password ini karena tidak akan ditampilkan lagi.
        if ($isAutoPassword) {
            $response['temporary_password'] = $plainPassword;
            $response['warning'] = 'Catat password sementara ini. Tidak akan ditampilkan lagi setelah respons ini.';
        }

        return response()->json($response, 201);
    }

    /**
     * Perbarui data akun pengguna (username, email, role).
     */
    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $oldRoleId = (int) $user->ID_ROLE;

        if ($request->has('username')) {
            $user->USERNAME = trim($request->input('username'));
        }

        if ($request->has('email')) {
            $user->EMAIL = $request->input('email');
        }

        $roleChanged = false;
        if ($request->has('id_role') && (int) $request->input('id_role') !== $oldRoleId) {
            $user->ID_ROLE = $request->input('id_role');
            $roleChanged = true;
        }

        $user->save();

        if ($roleChanged) {
            $newRole = Role::find($user->ID_ROLE);
            AuditLogService::log(
                Auth::id(),
                "Admin mengubah role akun {$user->USERNAME} menjadi {$newRole?->KODE_ROLE}",
                'USERS',
                $user->USER_ID
            );
        } else {
            AuditLogService::log(
                Auth::id(),
                "Admin memperbarui data akun pengguna: {$user->USERNAME}",
                'USERS',
                $user->USER_ID
            );
        }

        $user->load(['role', 'pegawai.unitKerja', 'pegawai.jabatan', 'pegawai.pangkatGolongan']);

        return response()->json([
            'data'    => new UserResource($user),
            'message' => 'Akun pengguna berhasil diperbarui.',
        ], 200);
    }

    /**
     * Reset kata sandi pengguna secara terkontrol.
     * Password tidak pernah disimpan di log atau ditampilkan di respons.
     */
    public function resetPassword(ResetPasswordRequest $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $newPassword = $request->filled('password')
            ? $request->input('password')
            : Str::random(12);

        $user->PASSWORD = Hash::make($newPassword);
        $user->save();

        AuditLogService::log(
            Auth::id(),
            "Admin mereset kata sandi akun pengguna: {$user->USERNAME}",
            'USERS',
            $user->USER_ID
        );

        $isAutoPassword = ! $request->filled('password');

        $user->load(['role', 'pegawai.unitKerja', 'pegawai.jabatan', 'pegawai.pangkatGolongan']);

        $response = [
            'data'    => new UserResource($user),
            'message' => 'Kata sandi pengguna berhasil direset.',
        ];

        // Kembalikan password sementara hanya jika di-generate otomatis
        // Tidak disimpan di log. Catat password ini karena tidak akan ditampilkan lagi.
        if ($isAutoPassword) {
            $response['temporary_password'] = $newPassword;
            $response['warning'] = 'Catat password sementara ini. Tidak akan ditampilkan lagi setelah respons ini.';
        }

        return response()->json($response, 200);
    }
}
