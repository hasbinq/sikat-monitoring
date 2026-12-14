<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';
    protected $primaryKey = 'role_id';
    public $timestamps = false;
    protected $fillable = ['kode', 'nama_role'];

    public function pengguna() { return $this->hasMany(User::class, 'role_id'); }
}
