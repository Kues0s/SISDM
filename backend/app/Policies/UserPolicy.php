<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar akun.
     */
    public function viewAny(User $user): bool
    {
        return $user->role?->KODE_ROLE === 'ADMN';
    }

    /**
     * Tentukan apakah pengguna dapat melihat akun tertentu.
     */
    public function view(User $user, User $model): bool
    {
        return $user->role?->KODE_ROLE === 'ADMN' || (int) $user->USER_ID === (int) $model->USER_ID;
    }

    /**
     * Tentukan apakah pengguna dapat membuat akun baru.
     */
    public function create(User $user): bool
    {
        return $user->role?->KODE_ROLE === 'ADMN';
    }

    /**
     * Tentukan apakah pengguna dapat memperbarui akun.
     */
    public function update(User $user, User $model): bool
    {
        return $user->role?->KODE_ROLE === 'ADMN';
    }

    /**
     * Tentukan apakah pengguna dapat mereset kata sandi akun.
     */
    public function resetPassword(User $user, User $model): bool
    {
        return $user->role?->KODE_ROLE === 'ADMN';
    }

    /**
     * Tentukan apakah pengguna dapat mengubah kata sandi sendiri.
     */
    public function updatePassword(User $user, User $model): bool
    {
        return (int) $user->USER_ID === (int) $model->USER_ID;
    }
}
