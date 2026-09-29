<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahapanApproval extends Model
{
    protected $table = 'TAHAPAN_APPROVAL';
    protected $primaryKey = 'ID_APPROVAL';
    public $timestamps = false;

    protected $fillable = [
        'ID_LAYANAN',
        'ID_ROLE',
        'URUTAN',
        'NAMA_TAHAP',
    ];

    protected function casts(): array
    {
        return [
            'URUTAN' => 'integer',
        ];
    }

    public function jenisLayanan()
    {
        return $this->belongsTo(JenisLayanan::class, 'ID_LAYANAN', 'ID_LAYANAN');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'ID_ROLE', 'ID_ROLE');
    }

    public function approvalLog()
    {
        return $this->hasMany(ApprovalLog::class, 'ID_APPROVAL', 'ID_APPROVAL');
    }
}
