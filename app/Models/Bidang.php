<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bidang extends Model
{
    protected $table = 'bidang';
    protected $primaryKey = 'bidang_id';
    public $timestamps = false;
    protected $fillable = ['nama_bidang'];

    public function pengguna() { return $this->hasMany(User::class, 'bidang_id'); }
    public function pengeluaran() { return $this->hasMany(Pengeluaran::class, 'bidang_id'); }
}
