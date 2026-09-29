<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailBerkas extends Model
{
    protected $table = 'DETAIL_BERKAS';
    protected $primaryKey = 'ID_DETAIL_BERKAS';
    public $timestamps = false;

    /**
     * Strictly allowlisted attributes.
     * STATUS_VERIFIKASI, NOMER_VERSI, FILE_PATH, and DIUNGGAH_PADA are excluded from general mass assignment.
     */
    protected $fillable = [
        'CATATAN',
    ];

    /**
     * Hidden attributes for serialization.
     * Rule 7: Jangan pernah mengembalikan PASSWORD atau FILE_PATH di respons API.
     */
    protected $hidden = [
        'FILE_PATH',
    ];

    protected function casts(): array
    {
        return [
            'NOMER_VERSI' => 'integer',
            'DIUNGGAH_PADA' => 'datetime',
        ];
    }

    public function persyaratanPengajuan()
    {
        return $this->belongsTo(PersyaratanPengajuan::class, 'ID_ITEM', 'ID_ITEM');
    }
}
