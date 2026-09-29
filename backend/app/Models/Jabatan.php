<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jabatan extends Model
{
    protected $table = 'JABATAN';
    protected $primaryKey = 'ID_JABATAN';
    public $timestamps = false;

    protected $fillable = [
        'NAMA_JABATAN',
        'JENIS_JABATAN',
    ];

    public function pegawai()
    {
        return $this->hasMany(Pegawai::class, 'ID_JABATAN', 'ID_JABATAN');
    }

    public function riwayatJabatan()
    {
        return $this->hasMany(RiwayatJabatan::class, 'ID_JABATAN', 'ID_JABATAN');
    }
}
