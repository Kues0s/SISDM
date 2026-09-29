<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersyaratanMaster extends Model
{
    protected $table = 'PERSYARATAN_MASTER';
    protected $primaryKey = 'ID_PERSYARATAN';
    public $timestamps = false;

    protected $fillable = [
        'ID_LAYANAN',
        'NAMA_PERSYARATAN',
        'WAJIB',
        'URUTAN',
    ];

    protected function casts(): array
    {
        return [
            'WAJIB' => 'boolean',
            'URUTAN' => 'integer',
        ];
    }

    public function jenisLayanan()
    {
        return $this->belongsTo(JenisLayanan::class, 'ID_LAYANAN', 'ID_LAYANAN');
    }

    public function persyaratanPengajuan()
    {
        return $this->hasMany(PersyaratanPengajuan::class, 'ID_PERSYARATAN', 'ID_PERSYARATAN');
    }
}
