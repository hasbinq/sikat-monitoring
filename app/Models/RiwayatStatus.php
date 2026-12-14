<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';
    protected $primaryKey = 'riwayat_id';
    public $timestamps = false;
    protected $fillable = ['rincian_id', 'user_id', 'status_sebelum', 'status_sesudah', 'waktu'];
    protected $casts = ['waktu' => 'datetime'];

    public function rincian() { return $this->belongsTo(RincianPengeluaran::class, 'rincian_id'); }
    public function petugas() { return $this->belongsTo(User::class, 'user_id'); }
}
