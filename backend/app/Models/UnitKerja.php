<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitKerja extends Model
{
    protected $table = 'UNIT_KERJA';
    protected $primaryKey = 'ID_UNIT';
    public $timestamps = false;

    protected $fillable = [
        'NAMA_UNIT',
        'TIPE_UNIT',
    ];

    public function pegawai()
    {
        return $this->hasMany(Pegawai::class, 'ID_UNIT', 'ID_UNIT');
    }
}
