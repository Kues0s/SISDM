<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisLayanan extends Model
{
    protected $table = 'JENIS_LAYANAN';
    protected $primaryKey = 'ID_LAYANAN';
    public $timestamps = false;

    protected $fillable = [
        'KODE_LAYANAN',
        'NAMA_LAYANAN',
        'KATEGORI',
        'STATUS_LAYANAN',
    ];

    public function periodePengajuan()
    {
        return $this->hasMany(PeriodePengajuan::class, 'ID_LAYANAN', 'ID_LAYANAN');
    }

    public function persyaratanMaster()
    {
        return $this->hasMany(PersyaratanMaster::class, 'ID_LAYANAN', 'ID_LAYANAN');
    }

    public function tahapanApproval()
    {
        return $this->hasMany(TahapanApproval::class, 'ID_LAYANAN', 'ID_LAYANAN');
    }
}
