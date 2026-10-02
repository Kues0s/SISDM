<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodePengajuan extends Model
{
    protected $table = 'PERIODE_PENGAJUAN';
    protected $primaryKey = 'ID_PERIODE';
    public $timestamps = false;

    protected $fillable = [
        'ID_LAYANAN',
        'NAMA_PERIODE',
        'TAHUN',
        'STATUS_PERIODE',
        'DITUTUP_PADA',
    ];

    protected function casts(): array
    {
        return [
            'TAHUN' => 'integer',
            'DITUTUP_PADA' => 'datetime',
        ];
    }

    public function jenisLayanan()
    {
        return $this->belongsTo(JenisLayanan::class, 'ID_LAYANAN', 'ID_LAYANAN');
    }

    public function pengajuan()
    {
        return $this->hasMany(Pengajuan::class, 'ID_PERIODE', 'ID_PERIODE');
    }
}
