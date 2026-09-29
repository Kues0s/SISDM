<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailKgb extends Model
{
    protected $table = 'DETAIL_KGB';
    protected $primaryKey = 'ID_PENGAJUAN';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'GAJI_POKOK_LAMA',
        'TMT_KGB_DIAJUKAN',
        'TMT_KGB_TERAKHIR',
    ];

    protected function casts(): array
    {
        return [
            'GAJI_POKOK_LAMA' => 'integer',
            'TMT_KGB_DIAJUKAN' => 'date',
            'TMT_KGB_TERAKHIR' => 'date',
        ];
    }

    public function pengajuan()
    {
        return $this->belongsTo(Pengajuan::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }
}
