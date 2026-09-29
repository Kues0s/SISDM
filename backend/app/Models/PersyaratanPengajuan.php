<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersyaratanPengajuan extends Model
{
    protected $table = 'PERSYARATAN_PENGAJUAN';
    protected $primaryKey = 'ID_ITEM';
    public $timestamps = false;

    /**
     * Strictly allowlisted attributes.
     * DIBEKUKAN_PADA is excluded from mass assignment.
     */
    protected $fillable = [
        'ID_PERSYARATAN',
        'NAMA_PERSYARATAN',
        'WAJIB',
        'URUTAN',
    ];

    protected function casts(): array
    {
        return [
            'WAJIB' => 'boolean',
            'URUTAN' => 'integer',
            'DIBEKUKAN_PADA' => 'datetime',
        ];
    }

    public function pengajuan()
    {
        return $this->belongsTo(Pengajuan::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function persyaratanMaster()
    {
        return $this->belongsTo(PersyaratanMaster::class, 'ID_PERSYARATAN', 'ID_PERSYARATAN');
    }

    public function detailBerkas()
    {
        return $this->hasMany(DetailBerkas::class, 'ID_ITEM', 'ID_ITEM');
    }

    public function berkasTerkini()
    {
        return $this->hasOne(DetailBerkas::class, 'ID_ITEM', 'ID_ITEM')->latestOfMany('NOMER_VERSI');
    }
}
