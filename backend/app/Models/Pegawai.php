<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'PEGAWAI';
    protected $primaryKey = 'ID_PEGAWAI';
    public $timestamps = false;

    protected $fillable = [
        'ID_UNIT',
        'ID_JABATAN',
        'ID_PANGKAT',
        'NIP',
        'NAMA_PEGAWAI',
        'TEMPAT_LAHIR',
        'TGL_LAHIR',
        'JENIS_KELAMIN',
        'NOMER_HP',
        'TMT_KGB_TERAKHIR',
    ];

    protected function casts(): array
    {
        return [
            'TGL_LAHIR' => 'date',
            'TMT_KGB_TERAKHIR' => 'date',
        ];
    }

    public function user()
    {
        return $this->hasOne(User::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'ID_UNIT', 'ID_UNIT');
    }

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'ID_JABATAN', 'ID_JABATAN');
    }

    public function pangkatGolongan()
    {
        return $this->belongsTo(PangkatGolongan::class, 'ID_PANGKAT', 'ID_PANGKAT');
    }

    public function riwayatJabatan()
    {
        return $this->hasMany(RiwayatJabatan::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }

    public function riwayatPangkat()
    {
        return $this->hasMany(RiwayatPangkat::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }

    public function pengajuan()
    {
        return $this->hasMany(Pengajuan::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }
}
