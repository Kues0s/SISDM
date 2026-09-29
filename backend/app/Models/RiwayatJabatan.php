<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatJabatan extends Model
{
    protected $table = 'RIWAYAT_JABATAN';
    protected $primaryKey = 'ID_RIWAYAT';
    public $timestamps = false;

    protected $fillable = [
        'ID_PEGAWAI',
        'ID_JABATAN',
        'TMT_JABATAN',
        'NOMER_SK',
        'TANGGAL_SK',
        'FILE_SK',
    ];

    protected $hidden = [
        'FILE_SK',
    ];

    protected function casts(): array
    {
        return [
            'TMT_JABATAN' => 'date',
            'TANGGAL_SK' => 'date',
        ];
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'ID_JABATAN', 'ID_JABATAN');
    }
}
