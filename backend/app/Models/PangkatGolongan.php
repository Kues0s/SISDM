<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PangkatGolongan extends Model
{
    protected $table = 'PANGKAT_GOLONGAN';
    protected $primaryKey = 'ID_PANGKAT';
    public $timestamps = false;

    protected $fillable = [
        'NAMA_PANGKAT',
        'GOLONGAN_RUANG',
        'URUTAN_TINGKAT',
    ];

    public function pegawai()
    {
        return $this->hasMany(Pegawai::class, 'ID_PANGKAT', 'ID_PANGKAT');
    }

    public function riwayatPangkat()
    {
        return $this->hasMany(RiwayatPangkat::class, 'ID_PANGKAT', 'ID_PANGKAT');
    }
}
