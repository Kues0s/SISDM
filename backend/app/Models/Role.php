<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'ROLES';
    protected $primaryKey = 'ID_ROLE';
    public $timestamps = false;

    protected $fillable = [
        'KODE_ROLE',
        'NAMA_ROLE',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'ID_ROLE', 'ID_ROLE');
    }

    public function tahapanApproval()
    {
        return $this->hasMany(TahapanApproval::class, 'ID_ROLE', 'ID_ROLE');
    }
}
