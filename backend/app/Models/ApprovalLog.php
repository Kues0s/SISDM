<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalLog extends Model
{
    protected $table = 'APPROVAL_LOG';
    protected $primaryKey = 'ID_APPROVAL_LOG';
    public $timestamps = false;

    /**
     * Strictly allowlisted attributes.
     * KEPUTUSAN, ID_PENGAJUAN, USER_ID, ID_APPROVAL, and WAKTU are managed explicitly by business services.
     */
    protected $fillable = [
        'CATATAN',
    ];

    protected function casts(): array
    {
        return [
            'WAKTU' => 'datetime',
        ];
    }

    public function pengajuan()
    {
        return $this->belongsTo(Pengajuan::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'USER_ID');
    }

    public function tahapanApproval()
    {
        return $this->belongsTo(TahapanApproval::class, 'ID_APPROVAL', 'ID_APPROVAL');
    }
}
