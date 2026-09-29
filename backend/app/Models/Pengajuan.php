<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengajuan extends Model
{
    protected $table = 'PENGAJUAN';
    protected $primaryKey = 'ID_PENGAJUAN';
    public $timestamps = false;

    /**
     * Strictly allowlisted attributes.
     * ID_PEGAWAI (pemilik) and STATUS_PENGAJUAN (status) are excluded from mass assignment.
     */
    protected $fillable = [
        'ID_PERIODE',
    ];

    protected function casts(): array
    {
        return [
            'TANGGAL_PENGAJUAN' => 'date',
        ];
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'ID_PEGAWAI', 'ID_PEGAWAI');
    }

    public function periodePengajuan()
    {
        return $this->belongsTo(PeriodePengajuan::class, 'ID_PERIODE', 'ID_PERIODE');
    }

    public function detailKgb()
    {
        return $this->hasOne(DetailKgb::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function persyaratanPengajuan()
    {
        return $this->hasMany(PersyaratanPengajuan::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function approvalLog()
    {
        return $this->hasMany(ApprovalLog::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }
}
