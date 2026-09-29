<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'NOTIFIKASI';
    protected $primaryKey = 'ID_NOTIFIKASI';
    public $timestamps = false;

    protected $fillable = [
        'USER_ID',
        'JUDUL',
        'PESAN',
        'IS_READ',
        'CREATED_AT',
    ];

    protected function casts(): array
    {
        return [
            'IS_READ' => 'boolean',
            'CREATED_AT' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'USER_ID');
    }
}
