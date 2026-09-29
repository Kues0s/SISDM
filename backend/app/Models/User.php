<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'USERS';
    protected $primaryKey = 'USER_ID';
    public $timestamps = false;

    /**
     * Strictly allowlisted attributes for mass assignment.
     * Note: ID_ROLE and ID_PEGAWAI are excluded to prevent mass assignment of role and ownership.
     */
    protected $fillable = [
        'USERNAME',
        'EMAIL',
    ];

    /**
     * Hidden attributes for serialization.
     * PASSWORD must NEVER be returned in responses.
     */
    protected $hidden = [
        'PASSWORD',
        'remember_token',
    ];

    /**
     * Override authentication password column.
     */
    public function getAuthPasswordName(): string
    {
        return 'PASSWORD';
    }

    public function getAuthPassword(): string
    {
        return $this->PASSWORD;
    }

    // Relasi ke Role
    public function role()
    {
        return $this->belongsTo(Role::class, 'ID_ROLE', 'ID_ROLE');
    }

    // Relasi ke Pegawai
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }

    // Relasi ke Log Aktivitas
    public function logAktivitas()
    {
        return $this->hasMany(LogAktivitas::class, 'USER_ID', 'USER_ID');
    }

    // Relasi ke Notifikasi
    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'USER_ID', 'USER_ID');
    }

    // Relasi ke Approval Log
    public function approvalLog()
    {
        return $this->hasMany(ApprovalLog::class, 'USER_ID', 'USER_ID');
    }
}
