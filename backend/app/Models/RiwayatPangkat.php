<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPangkat extends Model
{
    protected $table = 'RIWAYAT_PANGKAT';
    protected $primaryKey = 'ID_RIWAYAT_PANGKAT';
    public $timestamps = false;

    protected $fillable = [
        'ID_PEGAWAI',
        'ID_PANGKAT',
        'TMT_PANGKAT',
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
            'TMT_PANGKAT' => 'date',
            'TANGGAL_SK' => 'date',
        ];
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }

    public function pangkatGolongan()
    {
        return $this->belongsTo(PangkatGolongan::class, 'ID_PANGKAT', 'ID_PANGKAT');
    }
}
