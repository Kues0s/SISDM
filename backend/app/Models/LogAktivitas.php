<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'LOG_AKTIVITAS';
    protected $primaryKey = 'ID_LOG';
    public $timestamps = false;

    protected $fillable = [
        'USER_ID',
        'AKTIVITAS',
        'ENTITY_TYPE',
        'ENTITY_ID',
        'WAKTU',
    ];

    protected function casts(): array
    {
        return [
            'ENTITY_ID' => 'integer',
            'WAKTU' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'USER_ID');
    }
}
