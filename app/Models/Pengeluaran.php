<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';
    protected $primaryKey = 'pengeluaran_id';
    protected $fillable = ['bidang_id', 'user_id', 'tanggal_pengambilan', 'nama_pengambil'];
    protected $casts = ['tanggal_pengambilan' => 'date'];

    public function bidang() { return $this->belongsTo(Bidang::class, 'bidang_id'); }
    public function pencatat() { return $this->belongsTo(User::class, 'user_id'); }
    public function rincian() { return $this->hasMany(RincianPengeluaran::class, 'pengeluaran_id'); }
}
